<?php
if (!defined('ABSPATH')) exit;

/**
 * SANITIZATION FUNCTIONS
 */
function slidecrafterreborn_sanitize_card($html) {
    $html = substr(trim($html), 0, 5000);
    $html = html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $html = preg_replace('/\s*<p>\s*<\/p>\s*/', '', $html);
    $html = preg_replace('/\s*<br\s*\/?>\s*/', '', $html);
    return wp_kses_post($html);
}

function slidecrafterreborn_sanitize_css($css) {
    $allowed_properties = [
        'color', 'background-color', 'font-size', 'font-weight', 'text-align',
        'padding', 'margin', 'border', 'border-radius', 'width', 'height',
        'display', 'position', 'top', 'right', 'bottom', 'left', 'line-height',
    ];
    $css = wp_strip_all_tags($css);
    $css_array = explode('}', $css);
    $sanitized_css = '';
    foreach ($css_array as $rule) {
        $parts = explode('{', $rule);
        if (count($parts) !== 2) continue;
        $selector = preg_replace('/[^a-zA-Z0-9\-_\s\.\#]/', '', trim($parts[0]));
        $prop_array = explode(';', trim($parts[1]));
        $valid_props = '';
        foreach ($prop_array as $prop) {
            $prop_parts = explode(':', $prop);
            if (count($prop_parts) !== 2) continue;
            $name = trim($prop_parts[0]);
            if (in_array($name, $allowed_properties)) {
                $valid_props .= "$name: " . sanitize_text_field($prop_parts[1]) . "; ";
            }
        }
        if ($valid_props) $sanitized_css .= "$selector { $valid_props } ";
    }
    return $sanitized_css;
}

/**
 * AJAX: SAVE SLIDE
 */
add_action('wp_ajax_slidecrafterreborn_save_slide', function() {
    // 1. Vérification de sécurité (Nonce)
    check_ajax_referer('slidecrafterreborn_save_slide', 'security');

    // 2. Récupération et Nettoyage sécurisé
    // On utilise wp_unslash() avant tout nettoyage pour éviter les doubles slashes de WP
    $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;

    $title = isset($_POST['title'])
        ? sanitize_text_field(wp_unslash($_POST['title']))
        : '';

    // Nettoyage des cartes (Tableau)
    // Nettoyage des cartes (Tableau)
    $cards = [];
    if ( isset( $_POST['cards'] ) && is_array( $_POST['cards'] ) ) {
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $unslashed_cards = wp_unslash( $_POST['cards'] );
        $limited_cards = array_slice( $unslashed_cards, 0, 10 );

        // On définit une liste d'autorisations massives pour wp_kses
        $allowed_html = wp_kses_allowed_html( 'post' );

        // On force l'autorisation du CSS inline et des attributs communs sur TOUTES les balises
        $tags = [ 'div', 'a', 'span', 'img', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'p', 'br', 'em', 'strong' ];
        foreach ( $tags as $tag ) {
            $allowed_html[$tag] = [
                'style' => true,
                'class' => true,
                'id'    => true,
                'href'  => true,
                'src'   => true,
                'alt'   => true,
                'target'=> true,
                'rel'   => true,
                'title' => true,
            ];
        }

        // On utilise wp_kses avec notre liste ultra-permissive au lieu de wp_kses_post
        $cards = array_map( function( $card ) use ( $allowed_html ) {
            return wp_kses( $card, $allowed_html );
        }, $limited_cards );
    }

    $valid_orderby = ['date', 'modified', 'title', 'rand'];
    $raw_orderby   = isset($_POST['wp_posts_orderby']) ? sanitize_key(wp_unslash($_POST['wp_posts_orderby'])) : 'date';
    $raw_order     = isset($_POST['wp_posts_order']) ? strtoupper(sanitize_key(wp_unslash($_POST['wp_posts_order']))) : 'DESC';

    // Paramètres (Settings)
    $settings = [
        'source_type'       => isset($_POST['source_type']) ? sanitize_key(wp_unslash($_POST['source_type'])) : 'manual',
        'transition_speed'  => isset($_POST['transition_speed']) ? absint(wp_unslash($_POST['transition_speed'])) : 3000,
        'animation_type'    => isset($_POST['animation_type']) ? sanitize_key(wp_unslash($_POST['animation_type'])) : 'slide',
        'slides_per_view'   => isset($_POST['slides_per_view']) ? absint(wp_unslash($_POST['slides_per_view'])) : 2,
        'space_between'     => isset($_POST['space_between']) ? absint(wp_unslash($_POST['space_between'])) : 20,
        'loop'              => isset($_POST['loop']) ? filter_var(wp_unslash($_POST['loop']), FILTER_VALIDATE_BOOLEAN) : false,
        'pagination'        => isset($_POST['pagination']) ? filter_var(wp_unslash($_POST['pagination']), FILTER_VALIDATE_BOOLEAN) : false,
        'navigation'        => isset($_POST['navigation']) ? filter_var(wp_unslash($_POST['navigation']), FILTER_VALIDATE_BOOLEAN) : false,
        'autoplay'          => isset($_POST['autoplay']) ? filter_var(wp_unslash($_POST['autoplay']), FILTER_VALIDATE_BOOLEAN) : false,
        'custom_css'        => isset($_POST['custom_css']) ? wp_strip_all_tags(wp_unslash($_POST['custom_css'])) : '',
        'wp_post_type'      => isset($_POST['wp_post_type']) ? sanitize_key(wp_unslash($_POST['wp_post_type'])) : 'post',
        'wp_posts_count'    => isset($_POST['wp_posts_count']) ? min(absint(wp_unslash($_POST['wp_posts_count'])), 10) : 5,
        'wp_posts_orderby'  => in_array($raw_orderby, $valid_orderby, true) ? $raw_orderby : 'date',
        'wp_posts_order'    => $raw_order === 'ASC' ? 'ASC' : 'DESC',
        'wp_posts_category' => isset($_POST['wp_posts_category']) ? sanitize_text_field(wp_unslash($_POST['wp_posts_category'])) : '',
    ];

    // 3. Préparation des données du Post
    $post_data = [
        'post_title'  => $title,
        'post_type'   => 'slcr_reborn_slide',
        'post_status' => 'publish',
    ];

    if ($post_id > 0) {
        $post_data['ID'] = $post_id;
        $result = wp_update_post($post_data, true); // true pour récupérer l'objet d'erreur si échec
    } else {
        $result = wp_insert_post($post_data, true);
    }

    // Gestion d'erreur
    if (is_wp_error($result)) {
        wp_send_json_error(['message' => $result->get_error_message()]);
    }

    // 4. Sauvegarde des Meta (On stocke un vrai tableau, update_post_meta gère la sérialisation)
    update_post_meta($result, '_slidecrafterreborn_data', [
        'title'    => $title,
        'cards'    => $cards,
        'settings' => $settings
    ]);

    wp_send_json_success([
        'id'        => $result,
        'is_update' => ($post_id > 0)
    ]);
});

/**
 * AJAX: PRODUCT SEARCH (Visual)
 */
add_action('wp_ajax_slidecrafterreborn_search_products', function() {
    check_ajax_referer( 'slidecrafterreborn_save_slide', 'security' );

    $term = isset($_REQUEST['term']) ? sanitize_text_field(wp_unslash($_REQUEST['term'])) : '';
    $products = wc_get_products(['status' => 'publish', 'limit' => 10, 's' => $term]);
    $results = [];

    foreach ($products as $product) {
        $results[] = [
            'id'    => $product->get_id(),
            'title' => $product->get_name(),
            'price' => wp_strip_all_tags($product->get_price_html()),
            'img'   => get_the_post_thumbnail_url($product->get_id(), 'thumbnail') ?: ''
        ];
    }
    wp_send_json_success($results);
});

/**
 * AJAX: GET PRODUCT HTML
 */
add_action('wp_ajax_slidecrafterreborn_get_product_html', function() {
    check_ajax_referer('slidecrafterreborn_save_slide', 'security');

    $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
    $product    = wc_get_product($product_id);
    if (!$product) wp_send_json_error();

    // 1. Récupération des données manquantes
    $thumbnail_url = get_the_post_thumbnail_url($product_id, 'medium') ?: wc_placeholder_img_src();
    $permalink     = get_permalink($product_id);
    $price_html    = $product->get_price_html(); // Récupère le prix ET la promo (déjà formaté HTML)

    // 2. Construction d'un HTML complet
    $html  = '<div class="product-preview" style="border:1px solid #ddd; padding:10px; text-align:center;">';
    $html .= '  <a href="' . esc_url($permalink) . '" target="_blank" style="text-decoration:none; color:inherit;">';
    $html .= '    <img src="' . esc_url($thumbnail_url) . '" style="max-width:100%; height:auto;">';
    $html .= '    <h4 style="margin:10px 0;">' . esc_html($product->get_name()) . '</h4>';
    $html .= '    <div class="price">' . $price_html . '</div>'; // ICI le prix et la promo
    $html .= '  </a>';
    $html .= '</div>';

    wp_send_json_success(['html' => $html]);
});
