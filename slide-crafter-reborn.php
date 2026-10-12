<?php
/**
 * Plugin Name: Slide Crafter Reborn
 * Plugin URI: https://github.com/tlloancy/slide-crafter-reborn
 * Description: Create responsive slider carousels with dynamic cards, real-time preview, shortcode, and a Gutenberg block.
 * Version: 2.1.0
 * Author: Thomas Lloancy
 * Author URI: https://github.com/tlloancy
 * License: GPL-2.0-or-later
 * License URI: http://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: slide-crafter-reborn
 * Domain Path: /languages
 * Requires PHP: 7.4
 * Requires at least: 6.3
 * Tested up to: 7.1
 */
if (!defined('ABSPATH')) {
    exit;
}

if (!defined('SLIDECRAFTERREBORN_VERSION')) {
    define('SLIDECRAFTERREBORN_VERSION', '2.1.0');
}
if (!defined('SLIDECRAFTERREBORN_URL')) {
    define('SLIDECRAFTERREBORN_URL', plugin_dir_url(__FILE__));
}
if (!defined('SLIDECRAFTERREBORN_DIR')) {
    define('SLIDECRAFTERREBORN_DIR', plugin_dir_path(__FILE__));
}

if (!function_exists('slidecrafterreborn_log')) {
    function slidecrafterreborn_log($message, $level = 'INFO') {
        if (defined('WP_DEBUG') && WP_DEBUG) {
            $levels    = ['ERROR' => 1, 'WARNING' => 2, 'INFO' => 3, 'DEBUG' => 4];
            $min_level = defined('SLIDECRAFTER_LOG_LEVEL') ? SLIDECRAFTER_LOG_LEVEL : 'ERROR';
            if (isset($levels[$level], $levels[$min_level]) && $levels[$level] <= $levels[$min_level]) {
                // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
                error_log('Slide Crafter Reborn [' . $level . ']: ' . $message);
            }
        }
    }
}

/**
 * Cards saved by very old versions were stored HTML-escaped (&lt;div&gt;…).
 * Decode them, but never touch cards that already contain real markup.
 */
if (!function_exists('slidecrafterreborn_unescape_html')) {
    function slidecrafterreborn_unescape_html($html) {
        $html = (string) $html;
        if (strpos($html, '<') === false && strpos($html, '&lt;') !== false) {
            return html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }
        return $html;
    }
}

require_once SLIDECRAFTERREBORN_DIR . 'includes/settings.php';
require_once SLIDECRAFTERREBORN_DIR . 'includes/cpt.php';
require_once SLIDECRAFTERREBORN_DIR . 'includes/render.php';
require_once SLIDECRAFTERREBORN_DIR . 'includes/ajax.php';
require_once SLIDECRAFTERREBORN_DIR . 'includes/ai-integration.php';
if (is_admin()) {
    require_once SLIDECRAFTERREBORN_DIR . 'includes/meta-boxes.php';
    require_once SLIDECRAFTERREBORN_DIR . 'includes/list-table.php';
    require_once SLIDECRAFTERREBORN_DIR . 'includes/portability.php';
}

function slidecrafterreborn_load_textdomain() {
    // Kept on purpose: the plugin ships its own fr_FR translation.
    load_plugin_textdomain('slide-crafter-reborn', false, dirname(plugin_basename(__FILE__)) . '/languages'); // phpcs:ignore PluginCheck.CodeAnalysis.DiscouragedFunctions.load_plugin_textdomainFound
}
add_action('init', 'slidecrafterreborn_load_textdomain', 1);

/* -------------------------------------------------------------------------
 * Block
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_register_block() {
    wp_register_script(
        'slidecrafterreborn-block-editor',
        SLIDECRAFTERREBORN_URL . 'js/block-editor.js',
        ['wp-blocks', 'wp-element', 'wp-i18n', 'wp-block-editor', 'wp-components', 'wp-server-side-render'],
        SLIDECRAFTERREBORN_VERSION,
        true
    );
    wp_set_script_translations('slidecrafterreborn-block-editor', 'slide-crafter-reborn', SLIDECRAFTERREBORN_DIR . 'languages');

    register_block_type_from_metadata(SLIDECRAFTERREBORN_DIR . 'blocks/slider', [
        'render_callback' => 'slidecrafterreborn_render_block',
    ]);
}
add_action('init', 'slidecrafterreborn_register_block', 10);

function slidecrafterreborn_localize_block_editor() {
    $slides  = get_posts([
        'post_type'      => 'slcr_reborn_slide',
        'posts_per_page' => 200,
        'post_status'    => 'publish',
        'orderby'        => 'title',
        'order'          => 'ASC',
        'no_found_rows'  => true,
    ]);
    $options = [];
    foreach ($slides as $slide) {
        $options[] = [
            'id'    => (string) $slide->ID,
            'title' => $slide->post_title !== '' ? $slide->post_title : sprintf(
                /* translators: %d: slide ID */
                __('Slide #%d', 'slide-crafter-reborn'),
                $slide->ID
            ),
        ];
    }
    wp_localize_script('slidecrafterreborn-block-editor', 'slidecrafterrebornBlock', [
        'slides'  => $options,
        'editUrl' => admin_url('post.php?action=edit&post='),
        'newUrl'  => admin_url('post-new.php?post_type=slcr_reborn_slide'),
        'listUrl' => admin_url('edit.php?post_type=slcr_reborn_slide'),
    ]);
}
add_action('enqueue_block_editor_assets', 'slidecrafterreborn_localize_block_editor');

/* -------------------------------------------------------------------------
 * Housekeeping
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_remove_metaboxes() {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if ($screen && $screen->post_type === 'slcr_reborn_slide') {
        remove_meta_box('submitdiv', 'slcr_reborn_slide', 'side');
        remove_meta_box('pageparentdiv', 'slcr_reborn_slide', 'side');
        remove_meta_box('slugdiv', 'slcr_reborn_slide', 'normal');
        remove_meta_box('litespeed_meta_boxes', 'slcr_reborn_slide', 'side');
    }
}
add_action('add_meta_boxes', 'slidecrafterreborn_remove_metaboxes', 999);

register_activation_hook(__FILE__, function () {
    slidecrafterreborn_register_cpt();
    flush_rewrite_rules(false);
    update_option('slidecrafterreborn_version', SLIDECRAFTERREBORN_VERSION);
});

/**
 * One-off upgrade work (runs once per version, never on every request).
 * 2.0.0: sliders no longer register public rewrite rules; flush the old ones away.
 */
function slidecrafterreborn_maybe_upgrade() {
    if (get_option('slidecrafterreborn_version') !== SLIDECRAFTERREBORN_VERSION) {
        flush_rewrite_rules(false);
        update_option('slidecrafterreborn_version', SLIDECRAFTERREBORN_VERSION);
    }
}
add_action('init', 'slidecrafterreborn_maybe_upgrade', 99);
