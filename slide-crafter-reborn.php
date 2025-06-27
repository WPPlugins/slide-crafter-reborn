<?php

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Plugin Name: Slide Crafter Reborn
 * Plugin URI: https://github.com/tlloancy/slide-crafter-reborn
 * Description: Create responsive slider carousels with dynamic cards, real-time preview, and shortcode output.
 * Version: 1.0.0
 * Author: Thomas Lloancy
 * Author URI: https://github.com/tlloancy
 * License: GPL-2.0-or-later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: slide-crafter-reborn
 * Domain Path: /languages
 * Requires PHP: 7.0
 */

require_once plugin_dir_path(__FILE__) . 'includes/cpt.php';
require_once plugin_dir_path(__FILE__) . 'includes/meta-boxes.php';
require_once plugin_dir_path(__FILE__) . 'includes/shortcodes.php';
require_once plugin_dir_path(__FILE__) . 'includes/ajax.php';

function slidecrafterreborn_enqueue_admin_scripts($hook) {
    if (!in_array($hook, ['post.php', 'post-new.php', 'edit.php']) || get_post_type() !== 'slcr_reborn_slide') {
        error_log('Slide Crafter Reborn: Not enqueuing scripts for hook: ' . $hook);
        return;
    }
    wp_enqueue_style('slidecrafterreborn-admin', plugin_dir_url(__FILE__) . 'css/admin.css', [], '1.0.0');
    wp_enqueue_style('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . 'css/swiper-bundle.css', [], '1.0.0');
    wp_enqueue_script('jquery');
    wp_enqueue_script('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . 'js/swiper-bundle.js', [], '1.0.0', false);
    wp_enqueue_script('slidecrafterreborn-admin', plugin_dir_url(__FILE__) . 'js/admin.js', ['jquery'], '1.0.0', false);
    wp_enqueue_script('slidecrafterreborn-preview', plugin_dir_url(__FILE__) . 'js/preview.js', ['jquery', 'slidecrafterreborn-swiper'], '1.0.0', false);

    $preview_css = "#preview-" . esc_attr(get_the_ID()) . ".slidecrafterreborn-slider-preview { padding:20px;background:#fafafa;border-radius:4px; }\n" .
                  "#preview-" . esc_attr(get_the_ID()) . " .swiper-button-prev, #preview-" . esc_attr(get_the_ID()) . " .swiper-button-next { color:gold;background:rgba(0,0,0,0.5);border-radius:50%;width:40px;height:40px;opacity:1;transition:opacity 0.3s;z-index:10; }\n" .
                  "#preview-" . esc_attr(get_the_ID()) . " .swiper-button-prev:hover, #preview-" . esc_attr(get_the_ID()) . " .swiper-button-next:hover { opacity:0.8; }\n" .
                  "#preview-" . esc_attr(get_the_ID()) . " .swiper-pagination-bullet-active { background:gold; }";
    wp_add_inline_style('slidecrafterreborn-swiper', $preview_css);

    $card_handler_js = "jQuery(document).ready(function($) {\n" .
                      "    var $cardsContainer = $('#slidecrafterreborn-cards');\n" .
                      "    var cardCount = $cardsContainer.find('.card-field').length;\n\n" .
                      "    $('#add-card').off('click').on('click', function(e) {\n" .
                      "        e.preventDefault();\n" .
                      "        console.log('Slide Crafter Reborn: Add card button clicked, current cardCount: ' + cardCount);\n" .
                      "        if (cardCount >= 10) {\n" .
                      "            alert('" . esc_js(__('Maximum 10 cards allowed.', 'slide-crafter-reborn')) . "');\n" .
                      "            return;\n" .
                      "        }\n" .
                      "        var newIndex = cardCount;\n" .
                      "        cardCount++;\n" .
                      "        var html = '<div class=\"card-field\" style=\"margin-bottom:20px;padding:10px;border:1px solid #ddd;border-radius:4px;background:#fafafa;\">' +\n" .
                      "                   '<label for=\"slide-card-' + newIndex + '\" style=\"display:block;color:#333;font-weight:600;margin-bottom:5px;\">' + '" . esc_js(__('Card', 'slide-crafter-reborn')) . "' + ' ' + (newIndex + 1) + ' HTML</label>' +\n" .
                      "                   '<textarea id=\"slide-card-' + newIndex + '\" name=\"cards[]\" style=\"width:100%;height:200px;border:1px solid #ccc;border-radius:4px;padding:10px;font-family:monospace;font-size:14px;resize:vertical;\" placeholder=\"Enter HTML for card ' + (newIndex + 1) + ' (e.g., &lt;article class=&quot;card&quot;&gt;...&lt;/article&gt;)\"></textarea>' +\n" .
                      "                   '<button class=\"button remove-card\" style=\"margin-top:5px;background:#dc3545;color:#fff;border:none;padding:8px 12px;border-radius:4px;\">' + '" . esc_js(__('Remove Card', 'slide-crafter-reborn')) . "' + '</button>' +\n" .
                      "                   '</div>';\n" .
                      "        $cardsContainer.append(html);\n" .
                      "        console.log('Slide Crafter Reborn: Card added, index: ' + newIndex + ', new cardCount: ' + cardCount);\n" .
                      "    });\n\n" .
                      "    $cardsContainer.off('click', '.remove-card').on('click', '.remove-card', function(e) {\n" .
                      "        e.preventDefault();\n" .
                      "        $(this).closest('.card-field').remove();\n" .
                      "        cardCount = Math.max(1, cardCount - 1);\n" .
                      "        console.log('Slide Crafter Reborn: Card removed, new cardCount: ' + cardCount);\n" .
                      "    });\n" .
                      "});";
    wp_add_inline_script('slidecrafterreborn-admin', $card_handler_js);

    wp_localize_script('slidecrafterreborn-admin', 'slidecrafterreborn_ajax', [
        'ajax_url' => admin_url('admin-ajax.php'),
        'save_nonce' => wp_create_nonce('slidecrafterreborn_save_slide'),
        'max_cards' => esc_js(__('Maximum 10 cards allowed.', 'slide-crafter-reborn')),
        'card_label' => esc_js(__('Card %d HTML', 'slide-crafter-reborn')),
        'remove_card' => esc_js(__('Remove Card', 'slide-crafter-reborn')),
        'no_cards' => esc_js(__('At least one card is required.', 'slide-crafter-reborn')),
        'saving' => esc_js(__('Saving slide...', 'slide-crafter-reborn')),
        'updated' => esc_js(__('Slide updated successfully!', 'slide-crafter-reborn')),
        'created' => esc_js(__('Slide created successfully!', 'slide-crafter-reborn')),
        'error' => esc_js(__('Error saving slide.', 'slide-crafter-reborn'))
    ]);
    error_log('Slide Crafter Reborn: Enqueued scripts for hook: ' . $hook);
}
add_action('admin_enqueue_scripts', 'slidecrafterreborn_enqueue_admin_scripts');

function slidecrafterreborn_enqueue_frontend_scripts() {
    if (!is_admin()) {
        wp_enqueue_style('slidecrafterreborn-frontend', plugin_dir_url(__FILE__) . 'css/frontend.css', [], '1.0.0');
        if (did_action('wp_enqueue_scripts')) {
            $settings = [];
            $unique_id = 'swiper-' . wp_generate_uuid4();
            $frontend_css = "#" . esc_attr($unique_id) . ".slidecrafterreborn-slider { padding:20px;background:#fafafa;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1); }\n" .
                           "#" . esc_attr($unique_id) . " .swiper-pagination-bullet-active { background:gold; }\n" .
                           "#" . esc_attr($unique_id) . " .swiper-slide { width:405px;text-align:center;display:flex;justify-content:center;align-items:center; }\n" .
                           "#" . esc_attr($unique_id) . " .swiper-wrapper { display:flex; }\n" .
                           "#" . esc_attr($unique_id) . " .swiper-button-prev, #" . esc_attr($unique_id) . " .swiper-button-next { color:gold;background:rgba(0,0,0,0.5);border-radius:50%;width:40px;height:40px;opacity:1;transition:opacity 0.3s;z-index:10; }\n" .
                           "#" . esc_attr($unique_id) . " .swiper-button-prev:hover, #" . esc_attr($unique_id) . " .swiper-button-next:hover { opacity:0.8; }\n" .
                           "@media (max-width:768px) { #" . esc_attr($unique_id) . " .swiper-slide { width:300px; } }";
            wp_add_inline_style('slidecrafterreborn-frontend', $frontend_css);

            if (!empty($settings['custom_css'])) {
                $sanitized_css = slidecrafterreborn_sanitize_css($settings['custom_css']);
                if (!empty($sanitized_css)) {
                    wp_add_inline_style('slidecrafterreborn-frontend', "#" . esc_attr($unique_id) . " .swiper-slide { " . esc_attr($sanitized_css) . " }");
                }
            }
        }
    }
}
add_action('wp_enqueue_scripts', 'slidecrafterreborn_enqueue_frontend_scripts');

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
        echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__('Slide Crafter Reborn is active. Create slider carousels under the Slides menu.', 'slide-crafter-reborn') . '</p></div>';
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>' . esc_html__('Slide Crafter Reborn: The Slides CPT is not registered. Check debug.log.', 'slide-crafter-reborn') . '</p></div>';
    }
}
add_action('admin_notices', 'slidecrafterreborn_admin_notices');

register_activation_hook(__FILE__, function () {
    error_log('Slide Crafter Reborn: Plugin activated');
    wp_cache_flush();
    flush_rewrite_rules(false);
});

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
