<?php
/**
 * "Slides" list screen: useful columns, one-click shortcode copy, duplicate action.
 */
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_manage_columns($columns) {
    $new = [];
    foreach ($columns as $key => $label) {
        if ($key === 'date') {
            $new['scr_shortcode'] = esc_html__('Shortcode', 'slide-crafter-reborn');
            $new['scr_source']    = esc_html__('Content', 'slide-crafter-reborn');
            $new['scr_effect']    = esc_html__('Effect', 'slide-crafter-reborn');
        }
        $new[$key] = $label;
    }
    return $new;
}
add_filter('manage_slcr_reborn_slide_posts_columns', 'slidecrafterreborn_manage_columns');

function slidecrafterreborn_custom_column($column, $post_id) {
    if (strpos($column, 'scr_') !== 0) {
        return;
    }
    if ($column === 'scr_shortcode') {
        $code = '[slidecrafterreborn_slide id="' . (int) $post_id . '"]';
        echo '<span class="scr-copy"><code>' . esc_html($code) . '</code> ';
        echo '<button type="button" class="button button-small scr-copy__btn" data-copy="' . esc_attr($code) . '" data-done="' . esc_attr__('Copied!', 'slide-crafter-reborn') . '">' . esc_html__('Copy', 'slide-crafter-reborn') . '</button></span>';
        return;
    }
    $slide = slidecrafterreborn_get_slide($post_id);
    $s     = $slide['settings'];
    if ($column === 'scr_source') {
        if ($s['source_type'] === 'wp_posts') {
            $type = get_post_type_object($s['wp_post_type']);
            echo esc_html(sprintf(
                /* translators: %s: post type label */
                __('Latest: %s', 'slide-crafter-reborn'),
                $type ? $type->labels->name : $s['wp_post_type']
            ));
        } elseif ($s['source_type'] === 'woo_featured') {
            esc_html_e('WooCommerce products', 'slide-crafter-reborn');
        } else {
            echo esc_html(sprintf(
                /* translators: %d: number of cards */
                _n('%d card', '%d cards', count($slide['cards']), 'slide-crafter-reborn'),
                count($slide['cards'])
            ));
        }
    } elseif ($column === 'scr_effect') {
        $effects = slidecrafterreborn_effects();
        echo esc_html($effects[$s['animation_type']]['label']);
    }
}
add_action('manage_slcr_reborn_slide_posts_custom_column', 'slidecrafterreborn_custom_column', 10, 2);

function slidecrafterreborn_row_actions($actions, $post) {
    if ($post->post_type !== 'slcr_reborn_slide' || !current_user_can('edit_post', $post->ID)) {
        return $actions;
    }
    unset($actions['inline hide-if-no-js']);
    $url = wp_nonce_url(
        admin_url('admin.php?action=slidecrafterreborn_duplicate&post=' . (int) $post->ID),
        'slidecrafterreborn_duplicate_' . (int) $post->ID
    );
    $actions['scr_duplicate'] = '<a href="' . esc_url($url) . '">' . esc_html__('Duplicate', 'slide-crafter-reborn') . '</a>';
    $actions['scr_export'] = '<a href="' . esc_url(slidecrafterreborn_portable_export_url($post->ID)) . '">' . esc_html__('Export', 'slide-crafter-reborn') . '</a>';
    return $actions;
}
add_filter('post_row_actions', 'slidecrafterreborn_row_actions', 10, 2);

function slidecrafterreborn_duplicate_slide() {
    $post_id = isset($_GET['post']) ? absint($_GET['post']) : 0;
    check_admin_referer('slidecrafterreborn_duplicate_' . $post_id);
    $post = get_post($post_id);
    if (!$post || $post->post_type !== 'slcr_reborn_slide' || !current_user_can('edit_post', $post_id) || !current_user_can('edit_posts')) {
        wp_die(esc_html__('You are not allowed to duplicate this slide.', 'slide-crafter-reborn'), '', ['response' => 403]);
    }
    $new_title = sprintf(
        /* translators: %s: original slide title */
        __('%s (copy)', 'slide-crafter-reborn'),
        $post->post_title
    );
    $new_id = wp_insert_post([
        'post_type'   => 'slcr_reborn_slide',
        'post_status' => slidecrafterreborn_status_for_save(),
        'post_title'  => wp_slash($new_title),
    ], true);
    if (is_wp_error($new_id)) {
        wp_die(esc_html($new_id->get_error_message()));
    }
    $data = get_post_meta($post_id, '_slidecrafterreborn_data', true);
    if (is_array($data)) {
        $data['title'] = $new_title;
        update_post_meta($new_id, '_slidecrafterreborn_data', wp_slash($data));
    }
    wp_safe_redirect(admin_url('post.php?post=' . (int) $new_id . '&action=edit'));
    exit;
}
add_action('admin_action_slidecrafterreborn_duplicate', 'slidecrafterreborn_duplicate_slide');
