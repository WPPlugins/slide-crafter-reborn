<?php
/**
 * AJAX endpoints: save, live preview, WooCommerce product helpers.
 */
if (!defined('ABSPATH')) exit;

/**
 * Turn the editor's form fields into clean cards + settings.
 *
 * @param array $src Unslashed request data (cards[], slidecrafterreborn_settings[], slidecrafterreborn_custom_css).
 * @return array{cards: string[], settings: array}
 */
function slidecrafterreborn_parse_request($src) {
    $raw = isset($src['slidecrafterreborn_settings']) && is_array($src['slidecrafterreborn_settings'])
        ? $src['slidecrafterreborn_settings']
        : [];

    // Unchecked checkboxes are simply absent from the request.
    foreach (['loop', 'pagination', 'navigation', 'autoplay', 'autoplay_pause_hover', 'autoplay_button', 'show_excerpt', 'wp_posts_exclude_current'] as $key) {
        if (!isset($raw[$key])) {
            $raw[$key] = false;
        }
    }
    if (isset($src['slidecrafterreborn_custom_css'])) {
        $raw['custom_css'] = (string) $src['slidecrafterreborn_custom_css'];
    }
    $settings = slidecrafterreborn_clean_settings($raw, slidecrafterreborn_default_settings());

    $cards = [];
    if (isset($src['cards']) && is_array($src['cards'])) {
        foreach (array_slice($src['cards'], 0, slidecrafterreborn_max_cards()) as $card) {
            if (!is_scalar($card)) {
                continue;
            }
            $card = slidecrafterreborn_sanitize_card_html(slidecrafterreborn_unescape_html((string) $card));
            if (trim($card) !== '') {
                $cards[] = $card;
            }
        }
    }
    return ['cards' => $cards, 'settings' => $settings];
}

/**
 * Status a save should give the slide. Users who cannot publish posts keep their sliders as
 * drafts: a published slider is shown to every visitor through its shortcode.
 *
 * @param int $post_id Existing slide ID, or 0.
 */
function slidecrafterreborn_status_for_save($post_id = 0) {
    if (current_user_can('publish_posts')) {
        return 'publish';
    }
    $current = $post_id ? get_post_status($post_id) : '';
    return ($current && 'auto-draft' !== $current) ? $current : 'draft';
}

function slidecrafterreborn_store_slide_data($post_id, $title, $parsed) {
    // update_post_meta() unslashes its input: slash it so backslashes (CSS escapes…) survive.
    update_post_meta($post_id, '_slidecrafterreborn_data', wp_slash([
        'title'    => $title,
        'cards'    => $parsed['cards'],
        'settings' => $parsed['settings'],
    ]));
}

/**
 * AJAX: save a slide.
 */
add_action('wp_ajax_slidecrafterreborn_save_slide', function () {
    check_ajax_referer('slidecrafterreborn_save_slide', 'security');

    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    if ($post_id) {
        if (get_post_type($post_id) !== 'slcr_reborn_slide' || !current_user_can('edit_post', $post_id)) {
            wp_send_json_error(['message' => __('You are not allowed to edit this slide.', 'slide-crafter-reborn')], 403);
        }
        if (get_post_status($post_id) === 'trash') {
            wp_send_json_error(['message' => __('This slide is in the trash.', 'slide-crafter-reborn')], 409);
        }
    } elseif (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => __('You are not allowed to create slides.', 'slide-crafter-reborn')], 403);
    }

    $title  = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';
    $parsed = slidecrafterreborn_parse_request(wp_unslash($_POST));

    if ($parsed['settings']['source_type'] === 'manual' && empty($parsed['cards'])) {
        wp_send_json_error(['message' => __('At least one card is required.', 'slide-crafter-reborn')], 422);
    }

    $post_data = [
        'post_title'  => wp_slash($title),
        'post_type'   => 'slcr_reborn_slide',
        'post_status' => slidecrafterreborn_status_for_save($post_id),
    ];
    if ($post_id) {
        $post_data['ID'] = $post_id;
        $result = wp_update_post($post_data, true);
    } else {
        $result = wp_insert_post($post_data, true);
    }
    if (is_wp_error($result)) {
        wp_send_json_error(['message' => $result->get_error_message()], 500);
    }

    if ($title === '') {
        /* translators: %d: slide ID */
        $title = sprintf(__('Slide #%d', 'slide-crafter-reborn'), $result);
        wp_update_post(['ID' => $result, 'post_title' => wp_slash($title)]);
    }

    slidecrafterreborn_store_slide_data($result, $title, $parsed);

    wp_send_json_success([
        'id'        => (int) $result,
        'title'     => $title,
        'is_update' => $post_id > 0,
        'shortcode' => '[slidecrafterreborn_slide id="' . (int) $result . '"]',
        'count'     => count($parsed['cards']),
    ]);
});

/**
 * Fallback for a classic form submission (JavaScript disabled or broken).
 */
add_action('save_post_slcr_reborn_slide', function ($post_id) {
    if (wp_doing_ajax() || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
        return;
    }
    if (empty($_POST['slidecrafterreborn_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['slidecrafterreborn_nonce'])), 'slidecrafterreborn_save_slide')) {
        return;
    }
    if (!current_user_can('edit_post', $post_id) || !isset($_POST['slidecrafterreborn_settings'])) {
        return;
    }
    $parsed = slidecrafterreborn_parse_request(wp_unslash($_POST));
    slidecrafterreborn_store_slide_data($post_id, get_the_title($post_id), $parsed);
});

/**
 * AJAX: render the live preview from the *unsaved* form values, with exactly
 * the same renderer as the front-end.
 */
add_action('wp_ajax_slidecrafterreborn_preview', function () {
    check_ajax_referer('slidecrafterreborn_save_slide', 'security');
    if (!current_user_can('edit_posts')) {
        wp_send_json_error(['message' => __('Permission denied.', 'slide-crafter-reborn')], 403);
    }
    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
    $parsed  = slidecrafterreborn_parse_request(wp_unslash($_POST));
    $title   = isset($_POST['title']) ? sanitize_text_field(wp_unslash($_POST['title'])) : '';

    $html = slidecrafterreborn_render_slider([
        'id'       => $post_id,
        'title'    => $title,
        'cards'    => $parsed['cards'],
        'settings' => $parsed['settings'],
    ], ['dom_id' => 'scr-preview', 'preview' => true]);

    wp_send_json_success(['html' => $html]);
});

/**
 * AJAX: WooCommerce product search (Select2).
 */
add_action('wp_ajax_slidecrafterreborn_search_products', function () {
    check_ajax_referer('slidecrafterreborn_save_slide', 'security');
    if (!current_user_can('edit_posts') || !function_exists('wc_get_products')) {
        wp_send_json_error([], 403);
    }
    $term     = isset($_REQUEST['term']) ? sanitize_text_field(wp_unslash($_REQUEST['term'])) : '';
    $products = wc_get_products(['status' => 'publish', 'limit' => 10, 's' => $term]);
    $results  = [];
    foreach ($products as $product) {
        $results[] = [
            'id'    => $product->get_id(),
            'title' => $product->get_name(),
            'price' => wp_strip_all_tags($product->get_price_html()),
            'img'   => get_the_post_thumbnail_url($product->get_id(), 'thumbnail') ?: '',
        ];
    }
    wp_send_json_success($results);
});

/**
 * AJAX: HTML card for one WooCommerce product (inserted into a card textarea).
 */
add_action('wp_ajax_slidecrafterreborn_get_product_html', function () {
    check_ajax_referer('slidecrafterreborn_save_slide', 'security');
    if (!current_user_can('edit_posts') || !function_exists('wc_get_product')) {
        wp_send_json_error([], 403);
    }
    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    if ($product_id && 'publish' !== get_post_status($product_id) && !current_user_can('edit_post', $product_id)) {
        wp_send_json_error([], 403);
    }
    $html       = slidecrafterreborn_render_product_card($product_id);
    if ($html === '') {
        wp_send_json_error();
    }
    wp_send_json_success(['html' => $html]);
});
