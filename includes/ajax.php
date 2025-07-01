<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_sanitize_card($html) {
    $html = substr(trim($html), 0, 5000); // Limit HTML size to 5KB
    $allowed_tags = wp_kses_allowed_html('post');
    $allowed_tags['img']['alt'] = true; // Ensure alt attribute is allowed
    return wp_kses($html, $allowed_tags);
}

function slidecrafterreborn_sanitize_css($css) {
    $allowed_properties = [
        'color', 'background-color', 'font-size', 'font-weight', 'text-align',
        'padding', 'margin', 'border', 'border-radius', 'width', 'height',
        'display', 'position', 'top', 'right', 'bottom', 'left', 'line-height',
    ];
    $css = wp_strip_all_tags($css);
    $css = substr(trim($css), 0, 5000); // Limit CSS size to 5KB
    $css = preg_replace('/\/\*.*?\*\//s', '', $css);
    $css_array = explode('}', $css);
    $sanitized_css = '';
    foreach ($css_array as $rule) {
        $rule = trim($rule);
        if (empty($rule)) continue;
        $parts = explode('{', $rule);
        if (count($parts) !== 2) continue;
        $selector = trim($parts[0]);
        $selector = preg_replace('/[^a-zA-Z0-9\-_\s\.\#]/', '', $selector);
        $properties = trim($parts[1]);
        $prop_array = explode(';', $properties);
        $valid_props = '';
        foreach ($prop_array as $prop) {
            $prop = trim($prop);
            if (empty($prop)) continue;
            $prop_parts = explode(':', $prop);
            if (count($prop_parts) !== 2) continue;
            $prop_name = trim($prop_parts[0]);
            $prop_value = trim($prop_parts[1]);
            if (in_array($prop_name, $allowed_properties)) {
                $prop_value = wp_kses($prop_value, []);
                $valid_props .= "$prop_name: $prop_value; ";
            }
        }
        if (!empty($valid_props)) {
            $sanitized_css .= "$selector { $valid_props } ";
        }
    }
    error_log('Slide Crafter Reborn: Sanitized CSS, result length: ' . strlen($sanitized_css));
    return $sanitized_css;
}

function slidecrafterreborn_save_slide() {
    try {
        // Early memory check
        $memory_limit = ini_get('memory_limit');
        $memory_usage = memory_get_usage();
        $memory_threshold = 0.7 * (int)str_replace('M', '', $memory_limit) * 1024 * 1024;
        if ($memory_usage > $memory_threshold) {
            error_log('Slide Crafter Reborn: Early memory check failed: ' . $memory_usage . ' bytes');
            wp_send_json_error(['message' => esc_html__('Insufficient memory to save slide.', 'slide-crafter-reborn')]);
        }

        if (!isset($_POST['security']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['security'])), 'slidecrafterreborn_save_slide')) {
            error_log('Slide Crafter Reborn: Nonce verification failed');
            wp_send_json_error(['message' => esc_html__('Security check failed.', 'slide-crafter-reborn')]);
        }

        $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
        $title = isset($_POST['title']) ? sanitize_text_field($_POST['title']) : '';
        $cards = isset($_POST['cards']) ? array_slice(array_map('slidecrafterreborn_sanitize_card', (array)$_POST['cards']), 0, 10) : [];
        $custom_css = isset($_POST['custom_css']) ? slidecrafterreborn_sanitize_css($_POST['custom_css']) : '';
        $transition_speed = isset($_POST['transition_speed']) ? absint($_POST['transition_speed']) : 3000;
        $animation_type = isset($_POST['animation_type']) ? sanitize_key($_POST['animation_type']) : 'slide';
        $slides_per_view = isset($_POST['slides_per_view']) ? absint($_POST['slides_per_view']) : 2;
        $space_between = isset($_POST['space_between']) ? absint($_POST['space_between']) : 20;
        $loop = isset($_POST['loop']) ? filter_var($_POST['loop'], FILTER_VALIDATE_BOOLEAN) : true;
        $pagination = isset($_POST['pagination']) ? filter_var($_POST['pagination'], FILTER_VALIDATE_BOOLEAN) : true;
        $navigation = isset($_POST['navigation']) ? filter_var($_POST['navigation'], FILTER_VALIDATE_BOOLEAN) : false;
        $autoplay = isset($_POST['autoplay']) ? filter_var($_POST['autoplay'], FILTER_VALIDATE_BOOLEAN) : true;

        error_log('Slide Crafter Reborn: Received slide data, ID: ' . $post_id . ', title: ' . $title . ', cards count: ' . count($cards) . ', custom_css length: ' . strlen($custom_css) . ', memory usage: ' . memory_get_usage() . ' bytes');

        if (!$title) {
            error_log('Slide Crafter Reborn: Save failed - Title is required');
            wp_send_json_error(['message' => esc_html__('Title is required.', 'slide-crafter-reborn')]);
        }

        if (count($cards) > 10) {
            error_log('Slide Crafter Reborn: Save failed - Maximum 10 cards allowed');
            wp_send_json_error(['message' => esc_html__('Maximum 10 cards allowed.', 'slide-crafter-reborn')]);
        }

        if (empty($cards)) {
            error_log('Slide Crafter Reborn: Save failed - At least one card is required');
            wp_send_json_error(['message' => esc_html__('At least one card is required.', 'slide-crafter-reborn')]);
        }

        // Check memory before post operations
        $memory_usage = memory_get_usage();
        if ($memory_usage > $memory_threshold) {
            error_log('Slide Crafter Reborn: Pre-post memory check failed: ' . $memory_usage . ' bytes');
            wp_send_json_error(['message' => esc_html__('Insufficient memory for post operation.', 'slide-crafter-reborn')]);
        }

        $post_data = [
            'ID' => $post_id,
            'post_title' => $title,
            'post_type' => 'slcr_reborn_slide',
            'post_status' => 'publish',
        ];

        // Temporarily disable expensive hooks
        remove_all_actions('save_post');
        remove_all_actions('wp_insert_post');

        if ($post_id) {
            $result = wp_update_post($post_data, true);
        } else {
            $result = wp_insert_post($post_data, true);
        }

        if (is_wp_error($result)) {
            error_log('Slide Crafter Reborn: Title save failed for slide ID ' . $post_id . ': ' . $result->get_error_message());
            wp_send_json_error(['message' => sprintf(esc_html__('Title save failed: %s', 'slide-crafter-reborn'), $result->get_error_message())]);
        } else {
            $post_id = is_int($result) ? $result : $post_id;
            error_log('Slide Crafter Reborn: Title saved for slide ID ' . $post_id . ': ' . $title);
        }

        // Check memory before JSON encoding
        $memory_usage = memory_get_usage();
        if ($memory_usage > $memory_threshold) {
            error_log('Slide Crafter Reborn: Pre-JSON memory check failed: ' . $memory_usage . ' bytes');
            wp_send_json_error(['message' => esc_html__('Insufficient memory for data encoding.', 'slide-crafter-reborn')]);
        }

        $slide_data = [
            'title' => $title,
            'cards' => $cards,
            'settings' => [
                'transition_speed' => $transition_speed,
                'animation_type' => $animation_type,
                'slides_per_view' => $slides_per_view,
                'space_between' => $space_between,
                'loop' => $loop,
                'pagination' => $pagination,
                'navigation' => $navigation,
                'autoplay' => $autoplay,
                'custom_css' => $custom_css,
            ]
        ];

        $option_name = 'slidecrafterreborn_slide_' . $post_id;
        $update_result = update_option($option_name, json_encode($slide_data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

        if ($update_result === false) {
            error_log('Slide Crafter Reborn: Failed to update option ' . $option_name);
            wp_send_json_error(['message' => esc_html__('Failed to save slide content.', 'slide-crafter-reborn')]);
        }

        error_log('Slide Crafter Reborn: Saved slide ID ' . $post_id . ', option_name: ' . $option_name . ', memory usage: ' . memory_get_usage() . ' bytes');
        wp_send_json_success(['id' => $post_id, 'is_update' => $post_id !== absint($_POST['post_id'])]);
    } catch (Exception $e) {
        error_log('Slide Crafter Reborn: Save exception for slide ID ' . $post_id . ': ' . $e->getMessage());
        wp_send_json_error(['message' => sprintf(esc_html__('An unexpected error occurred: %s', 'slide-crafter-reborn'), $e->getMessage())]);
    }
}
add_action('wp_ajax_slidecrafterreborn_save_slide', 'slidecrafterreborn_save_slide');
