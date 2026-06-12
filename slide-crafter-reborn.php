<?php
/**
 * Plugin Name: Slide Crafter Reborn
 * Plugin URI: https://github.com/tlloancy/slide-crafter-reborn
 * Description: Create responsive slider carousels with dynamic cards, real-time preview, and shortcode output.
 * Version: 1.6.0
 * Author: Thomas Lloancy
 * Author URI: https://github.com/tlloancy
 * License: GPL-2.0-or-later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: slide-crafter-reborn
 * Domain Path: /languages
 * Requires PHP: 7.0
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('slidecrafterreborn_log')) {
    function slidecrafterreborn_log($message, $level = 'INFO') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $levels = ['ERROR' => 1, 'WARNING' => 2, 'INFO' => 3, 'DEBUG' => 4];
            $min_level = defined('SLIDECRAFTER_LOG_LEVEL') ? SLIDECRAFTER_LOG_LEVEL : 'ERROR';
            if ($levels[$level] <= $levels[$min_level]) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('Slide Crafter Reborn [' . $level . ']: ' . $message);
            }
        }
    }
}

if (!function_exists('slidecrafterreborn_unescape_html')) {
    function slidecrafterreborn_unescape_html($html) {
        return html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}

require_once plugin_dir_path(__FILE__) . 'includes/cpt.php';
require_once plugin_dir_path(__FILE__) . 'includes/meta-boxes.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes.php';
require_once plugin_dir_path(__FILE__) . 'includes/ajax.php';
require_once plugin_dir_path(__FILE__) . 'includes/ai-integration.php';

function slidecrafterreborn_enqueue_admin_scripts($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php', 'edit.php']) || get_post_type() !== 'slcr_reborn_slide') {
        slidecrafterreborn_log('Not enqueuing scripts for hook: ' . $hook, 'DEBUG');
        return;
    }

    // 1. SELECT2 (Local)
    wp_enqueue_style(
        'slidecrafterreborn-select2',
        plugin_dir_url(__FILE__) . 'css/select2.min.css',
        [],
        '4.0.13'
    );
    wp_enqueue_script(
        'slidecrafterreborn-select2',
        plugin_dir_url(__FILE__) . 'js/select2.min.js',
        ['jquery'],
        '4.0.13',
        true
    );

    // 2. STYLES ADMIN
    wp_enqueue_style(
        'slidecrafterreborn-admin-enhanced',
        plugin_dir_url(__FILE__) . 'css/admin-enhanced.css',
        [],
        '1.0.5'
    );
    wp_enqueue_style('slidecrafterreborn-admin', plugin_dir_url(__FILE__) . 'css/admin.css', [], '1.0.0');
    wp_enqueue_style('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . 'css/swiper-bundle.css', [], '8.4.7');

    // 3. SCRIPTS (Note la dépendance à Select2 pour admin.js)
    wp_enqueue_script('jquery');
    wp_enqueue_script('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . 'js/swiper-bundle.js', [], '8.4.7', true);

    // Ajout de la dépendance 'slidecrafterreborn-select2' ici
    wp_enqueue_script('slidecrafterreborn-admin', plugin_dir_url(__FILE__) . 'js/admin.js', ['jquery', 'slidecrafterreborn-select2'], '1.0.0', true);

    wp_enqueue_script('slidecrafterreborn-preview', plugin_dir_url(__FILE__) . 'js/preview.js', ['jquery', 'slidecrafterreborn-swiper'], '1.0.0', true);

    // 4. LOCALIZATION
    wp_localize_script('slidecrafterreborn-admin', 'slidecrafterreborn_ajax', [
        'ajax_url'    => admin_url('admin-ajax.php'),
        'save_nonce'  => wp_create_nonce('slidecrafterreborn_save_slide'),
        'preview_nonce' => wp_create_nonce('slidecrafterreborn_preview_nonce'),
        'max_cards'   => esc_js(__('Maximum 10 cards allowed.', 'slide-crafter-reborn')),
        'search_placeholder' => esc_js(__('Search for a product...', 'slide-crafter-reborn')),
        'remove_label'       => esc_js(__('Remove', 'slide-crafter-reborn')),
        /* translators: %d: The card number index. */
        'card_label'  => esc_js(__('Card %d HTML', 'slide-crafter-reborn')),
        'remove_card' => esc_js(__('Remove Card', 'slide-crafter-reborn')),
        'no_cards'    => esc_js(__('At least one card is required.', 'slide-crafter-reborn')),
        'saving'      => esc_js(__('Saving slide...', 'slide-crafter-reborn')),
        'updated'     => esc_js(__('Slide updated successfully!', 'slide-crafter-reborn')),
        'created'     => esc_js(__('Slide created successfully!', 'slide-crafter-reborn')),
        'error'       => esc_js(__('Error saving slide.', 'slide-crafter-reborn')),
        'ai_available' => slidecrafterreborn_ai_is_available() ? 'yes' : 'no'
    ]);
}
add_action('admin_enqueue_scripts', 'slidecrafterreborn_enqueue_admin_scripts');

function slidecrafterreborn_remove_metaboxes() {
    if (get_post_type() === 'slcr_reborn_slide') {
        remove_meta_box('submitdiv', 'slcr_reborn_slide', 'side');
        remove_meta_box('pageparentdiv', 'slcr_reborn_slide', 'side');
        remove_meta_box('slugdiv', 'slcr_reborn_slide', 'normal');
        remove_meta_box('litespeed_meta_boxes', 'slcr_reborn_slide', 'side');
    }
}
add_action('add_meta_boxes', 'slidecrafterreborn_remove_metaboxes', 999);

function slidecrafterreborn_admin_notices() {
    if (!current_user_can('manage_options')) return;
    $post_types = get_post_types(['_builtin' => false], 'objects');
    if (isset($post_types['slcr_reborn_slide'])) {
        slidecrafterreborn_log('Displaying success notice for active plugin', 'DEBUG');
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Slide Crafter Reborn is active. Create slider carousels under the Slides menu.', 'slide-crafter-reborn') . '</p></div>';
    } else {
        slidecrafterreborn_log('Displaying error notice for unregistered CPT', 'ERROR');
		// translators: %s = error message
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Slide Crafter Reborn: The Slides CPT is not registered. Check debug.log.', 'slide-crafter-reborn') . '</p></div>';
    }
}
add_action('admin_notices', 'slidecrafterreborn_admin_notices');

register_activation_hook(__FILE__, function () {
    slidecrafterreborn_log('Plugin activated', 'DEBUG');
    wp_cache_flush();
    flush_rewrite_rules(false);
});

function slidecrafterreborn_fix_escaped_cards() {
    global $wpdb;
    $options = $wpdb->get_results("SELECT option_name, option_value FROM $wpdb->options WHERE option_name LIKE 'slidecrafterreborn_slide_%'");
    foreach ($options as $option) {
        $data = json_decode($option->option_value, true);
        if (!isset($data['cards']) || !is_array($data['cards'])) {
            continue;
        }
        $data['cards'] = array_map(function($card) {
            return html_entity_decode($card, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }, $data['cards']);
        update_option($option->option_name, json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }
    slidecrafterreborn_log('Fixed escaped card content in database', 'DEBUG');
}
register_activation_hook(__FILE__, 'slidecrafterreborn_fix_escaped_cards');

function slidecrafterreborn_manage_columns($columns) {
    $new_columns = [];
    foreach ($columns as $key => $value) {
        $new_columns[$key] = $value;
        if ($key === 'title') {
            $new_columns['shortcode'] = esc_html__('Shortcode', 'slide-crafter-reborn');
        }
    }
    return $new_columns;
}
add_filter('manage_slcr_reborn_slide_posts_columns', 'slidecrafterreborn_manage_columns');

function slidecrafterreborn_custom_column($column, $post_id) {
    if ($column === 'shortcode') {
        echo '<code>[slidecrafterreborn_slide id="' . esc_attr($post_id) . '"]</code>';
    }
}
add_action('manage_slcr_reborn_slide_posts_custom_column', 'slidecrafterreborn_custom_column', 10, 2);
