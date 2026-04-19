<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_slide_metaboxes() {
    add_meta_box(
        'slidecrafterreborn_content',
        esc_html__('Slide Content', 'slide-crafter-reborn'),
        'slidecrafterreborn_content_callback',
        'slcr_reborn_slide',
        'normal',
        'high'
    );
    add_meta_box(
        'slidecrafterreborn_settings',
        esc_html__('Slide Settings', 'slide-crafter-reborn'),
        'slidecrafterreborn_settings_callback',
        'slcr_reborn_slide',
        'side',
        'default'
    );
}
add_action('add_meta_boxes', 'slidecrafterreborn_slide_metaboxes');

/**
 * Génère le rendu HTML riche d'un produit pour la preview
 */
function slidecrafterreborn_render_product_preview_card($post_id) {
    $product = wc_get_product($post_id);
    if (!$product) return '';

    $thumb = get_the_post_thumbnail_url($post_id, 'medium') ?: wc_placeholder_img_src();
    $title = get_the_title($post_id);
    $price = $product->get_price_html();

    // On utilise le même style que tes cartes manuelles pour la cohérence
    $html = '<div class="product-card-preview" style="text-align:center; width:100%; background:#fff; border:1px solid #ddd; padding:10px; border-radius:4px;">';
    $html .= '  <img src="' . esc_url($thumb) . '" style="max-width:100%; height:auto; margin-bottom:8px; border-radius:2px;">';
    $html .= '  <h4 style="margin:5px 0; font-size:14px; color:#333;">' . esc_html($title) . '</h4>';
    $html .= '  <div class="price" style="font-weight:bold; color:#d4af37;">' . $price . '</div>';
    $html .= '</div>';

    return $html;
}

function slidecrafterreborn_content_callback($post) {
    wp_nonce_field('slidecrafterreborn_save_slide', 'slidecrafterreborn_nonce');
    wp_nonce_field('slidecrafterreborn_preview_nonce', 'security_preview');
    $slide_data = get_post_meta($post->ID, '_slidecrafterreborn_data', true) ?: [];
    $settings = $slide_data['settings'] ?? [
        'animation_type' => 'slide',
        'slides_per_view' => 3,
        'space_between' => 20,
        'loop' => true,
        'pagination' => true,
        'navigation' => false,
        'autoplay' => false,
        'transition_speed' => 3000,
        'custom_css' => ''
    ];
    $cards = $slide_data['cards'] ?? [];
    $cards = is_array($cards) ? array_values(array_slice($cards, 0, 10)) : [];
    if (empty($cards)) {
        $cards = [''];
    }
    $custom_css = $settings['custom_css'] ?? '';
    $slides_per_view = $settings['animation_type'] === 'cube' ? 1 : ($settings['slides_per_view'] ?? 3);
    slidecrafterreborn_log('Rendering content callback for slide ID ' . $post->ID . ', cards count: ' . count($cards), 'DEBUG');
    ?>
    <div class="slidecrafterreborn-preview" style="border:1px solid #ddd;padding:20px;margin-bottom:20px;background:#fff;min-height:200px;overflow-x:auto;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);">
        <h3 style="color:#333;margin:0 0 10px;font-size:18px;"><?php esc_html_e('Real-time Preview', 'slide-crafter-reborn'); ?></h3>
        <div class="swiper slidecrafterreborn-slider-preview" id="preview-<?php echo esc_attr($post->ID); ?>">
            <div class="swiper-wrapper" style="display:flex;">
                <?php
                $source_type = $settings['source_type'] ?? 'manual';
                $preview_cards = [];
                if ($source_type === 'woo_featured' && class_exists('WooCommerce')) {
                    $args = ['post_type' => 'product', 'posts_per_page' => 5, 'tax_query' => [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'featured']]];
                    $query = new WP_Query($args);
                    if (!$query->have_posts()) {
                        $args = ['post_type' => 'product', 'posts_per_page' => 5, 'orderby' => 'date', 'order' => 'DESC'];
                        $query = new WP_Query($args);
                    }
                    while ($query->have_posts()) : $query->the_post();
						// Appel de la fonction commune
						// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contenu sécurisé dans la fonction de rendu
						$preview_cards[] = slidecrafterreborn_render_product_preview_card(get_the_id());
					endwhile;
					wp_reset_postdata();
                } else { $preview_cards = $cards; }

                foreach ($preview_cards as $card_content): ?>
                    <div class="swiper-slide" style="display:flex;justify-content:center;background:#eee;padding:10px;border-radius:4px;">
                        <?php echo wp_kses_post(slidecrafterreborn_unescape_html($card_content)); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="swiper-pagination slidecrafterreborn-pagination-preview active-bullet-gold" style="display:<?php echo esc_attr(($settings['pagination'] ?? true) ? 'block' : 'none'); ?>;margin-top:10px;"></div>
            <div class="swiper-button-prev" style="display:<?php echo esc_attr(($settings['navigation'] ?? false) ? 'block' : 'none'); ?>;"></div>
            <div class="swiper-button-next" style="display:<?php echo esc_attr(($settings['navigation'] ?? false) ? 'block' : 'none'); ?>;"></div>
        </div>
    </div>
    <style>
        #preview-<?php echo esc_attr($post->ID); ?>.slidecrafterreborn-slider-preview {
            padding:20px;background:#fafafa;border-radius:4px;
        }
        #preview-<?php echo esc_attr($post->ID); ?> .swiper-button-prev,
        #preview-<?php echo esc_attr($post->ID); ?> .swiper-button-next {
            color:gold;background:rgba(0,0,0,0.5);border-radius:50%;width:40px;height:40px;opacity:1;transition:opacity 0.3s;z-index:10;
        }
        #preview-<?php echo esc_attr($post->ID); ?> .swiper-button-prev:hover,
        #preview-<?php echo esc_attr($post->ID); ?> .swiper-button-next:hover {
            opacity:0.8;
        }
        #preview-<?php echo esc_attr($post->ID); ?> .swiper-pagination-bullet-active {
            background:gold;
        }
    </style>
    <h3 style="color:#333;font-size:16px;margin:10px 0;"><?php esc_html_e('Card Content (HTML)', 'slide-crafter-reborn'); ?></h3>
    <form id="slidecrafterreborn-form" style="background:#fff;padding:15px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);">
        <div id="slidecrafterreborn-cards">
    <?php foreach ($cards as $index => $card): ?>
    <div class="card-field" style="margin-bottom:20px;padding:10px;border:1px solid #ddd;border-radius:4px;background:#fafafa;">
        <label for="slide-card-<?php echo absint($index); ?>" style="display:block;color:#333;font-weight:600;margin-bottom:5px;">
            <?php /* translators: %d is the card index number */ printf(esc_html__('Card %d HTML', 'slide-crafter-reborn'), absint($index) + 1); ?>
        </label>

        <textarea id="slide-card-<?php echo absint($index); ?>" name="cards[]" style="width:100%;height:200px;border:1px solid #ccc;border-radius:4px;padding:10px;font-family:monospace;font-size:14px;resize:vertical;"><?php echo $card ? esc_textarea(slidecrafterreborn_unescape_html($card)) : ''; ?></textarea>

        <div style="margin-top:10px; display:flex; gap:10px; align-items:center;">
            <select class="woo-product-search" style="width:300px;"></select>

            <?php if ($index > 0): ?>
                <button type="button" class="button remove-card" style="background:#dc3545;color:#fff;border:none;padding:8px 12px;border-radius:4px; margin-left:auto;">
                    <?php esc_html_e('Remove Card', 'slide-crafter-reborn'); ?>
                </button>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
        </div>
        <p><button id="add-card" class="button button-secondary" type="button" style="background:#007bff;color:#fff;border:none;padding:8px 12px;border-radius:4px;"><?php esc_html_e('Add Card', 'slide-crafter-reborn'); ?></button></p>
        <p>
    <label for="slide-custom-css" style="display:block;color:#1e293b;font-weight:600;margin-bottom:10px;font-size:15px;">
        <?php esc_html_e('Custom CSS (Restricted)', 'slide-crafter-reborn'); ?>
    </label>

<textarea id="slide-custom-css" name="slide_custom_css" rows="14"><?php echo esc_textarea(slidecrafterreborn_prettify_css_for_display($custom_css)) ?></textarea>

    <small style="display:block;margin-top:8px;color:#64748b;font-size:12.5px;line-height:1.4;">
        <?php esc_html_e('Allowed properties: color, background-color, font-size, font-weight, text-align, padding, margin, border, border-radius, width, height, display, position, top, right, bottom, left, line-height', 'slide-crafter-reborn'); ?>
    </small>
</p>
    </form>
    <?php
}

function slidecrafterreborn_settings_callback($post) {
    $slide_data = get_post_meta($post->ID, '_slidecrafterreborn_data', true) ?: [];
    $settings = $slide_data['settings'] ?? [
        'animation_type' => 'slide',
        'slides_per_view' => 3,
        'space_between' => 20,
        'loop' => true,
        'pagination' => true,
        'navigation' => false,
        'autoplay' => false,
        'transition_speed' => 3000,
        'custom_css' => ''
    ];
    $transition_speed = $settings['transition_speed'] ?? 3000;
    $animation_type = $settings['animation_type'] ?? 'slide';
    $slides_per_view = $settings['slides_per_view'] ?? 3;
    $space_between = $settings['space_between'] ?? 20;
    $loop = $settings['loop'] ?? true;
    $pagination = $settings['pagination'] ?? true;
    $navigation = $settings['navigation'] ?? false;
    $autoplay = $settings['autoplay'] ?? false;
    slidecrafterreborn_log('Rendering settings callback for slide ID ' . $post->ID, 'DEBUG');
    ?>
    <div style="background:#fff;padding:15px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);">
        <p style="margin:8px 0;">
           <label for="source_type" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Data Source', 'slide-crafter-reborn'); ?></label>
           <select id="source_type" name="slidecrafterreborn_settings[source_type]" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;">
               <option value="manual" <?php selected($settings['source_type'] ?? 'manual', 'manual'); ?>><?php esc_html_e('Manual (HTML)', 'slide-crafter-reborn'); ?></option>
               <?php if (class_exists('WooCommerce')) : ?>
                   <option value="woo_featured" <?php selected($settings['source_type'] ?? 'manual', 'woo_featured'); ?>><?php esc_html_e('Featured Products (WooCommerce)', 'slide-crafter-reborn'); ?></option>
              <?php endif; ?>
           </select>
        </p>
        <p style="margin:8px 0;">
            <label for="slides_per_view" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Slides Per View', 'slide-crafter-reborn'); ?></label>
            <select id="slides_per_view" name="slidecrafterreborn_settings[slides_per_view]" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;">
                <option value="1" <?php selected($slides_per_view, 1); ?>>1</option>
                <option value="2" <?php selected($slides_per_view, 2); ?>>2</option>
                <option value="3" <?php selected($slides_per_view, 3); ?>>3</option>
                <option value="4" <?php selected($slides_per_view, 4); ?>>4</option>
            </select>
        </p>
        <p style="margin:8px 0;">
            <label for="space_between" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Space Between Slides (px)', 'slide-crafter-reborn'); ?></label>
            <input type="number" id="space_between" name="slidecrafterreborn_settings[space_between]" value="<?php echo esc_attr($space_between); ?>" min="0" max="50" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;" />
        </p>
        <p style="margin:8px 0;">
            <label for="loop" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><input type="checkbox" id="loop" name="slidecrafterreborn_settings[loop]" value="1" <?php checked($loop, true); ?> style="margin-right:5px;" /> <?php esc_html_e('Enable Loop', 'slide-crafter-reborn'); ?></label>
        </p>
        <p style="margin:8px 0;">
            <label for="pagination" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><input type="checkbox" id="pagination" name="slidecrafterreborn_settings[pagination]" value="1" <?php checked($pagination, true); ?> style="margin-right:5px;" /> <?php esc_html_e('Show Pagination', 'slide-crafter-reborn'); ?></label>
        </p>
        <p style="margin:8px 0;">
            <label for="navigation" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><input type="checkbox" id="navigation" name="slidecrafterreborn_settings[navigation]" value="1" <?php checked($navigation, true); ?> style="margin-right:5px;" /> <?php esc_html_e('Show Navigation Arrows', 'slide-crafter-reborn'); ?></label>
        </p>
        <p style="margin:8px 0;">
            <label for="autoplay" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><input type="checkbox" id="autoplay" name="slidecrafterreborn_settings[autoplay]" value="1" <?php checked($autoplay, true); ?> style="margin-right:5px;" /> <?php esc_html_e('Enable Autoplay', 'slide-crafter-reborn'); ?></label>
        </p>
        <p style="margin:8px 0;">
            <label for="transition_speed" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Autoplay Speed (ms)', 'slide-crafter-reborn'); ?></label>
            <input type="number" id="transition_speed" name="slidecrafterreborn_settings[transition_speed]" value="<?php echo esc_attr($transition_speed); ?>" min="100" max="10000" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;" />
        </p>
        <p style="margin:8px 0;">
            <label for="animation_type" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Animation Type', 'slide-crafter-reborn'); ?></label>
            <select id="animation_type" name="slidecrafterreborn_settings[animation_type]" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;">
                <option value="slide" <?php selected($animation_type, 'slide'); ?>><?php esc_html_e('Slide', 'slide-crafter-reborn'); ?></option>
                <option value="fade" <?php selected($animation_type, 'fade'); ?>><?php esc_html_e('Fade', 'slide-crafter-reborn'); ?></option>
                <option value="cube" <?php selected($animation_type, 'cube'); ?>><?php esc_html_e('Cube', 'slide-crafter-reborn'); ?></option>
            </select>
        </p>
        <p style="margin:8px 0;">
            <label for="slide-title" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Slide Title', 'slide-crafter-reborn'); ?></label>
            <input type="text" id="slide-title" name="slide_title" value="<?php echo esc_attr(get_the_title($post)); ?>" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;" />
        </p>
        <p style="margin:8px 0;">
            <label for="slide-shortcode" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Shortcode', 'slide-crafter-reborn'); ?></label>
            <div style="display:flex; gap:5px; align-items: stretch;">
                <input type="text" id="slide-shortcode" value="<?php echo $post->ID ? esc_attr('[slidecrafterreborn_slide id="' . $post->ID . '"]') : ''; ?>" data-post-id="<?php echo esc_attr($post->ID); ?>" readonly style="flex-grow:1; padding:8px; border:1px solid #ccc; border-radius:4px; background:#f5f5f5; color:#333; margin:0;" />
                <button type="button" id="copy-shortcode" class="button" title="<?php esc_attr_e('Copy to clipboard', 'slide-crafter-reborn'); ?>" style="display:flex; align-items:center; justify-content:center; padding: 0 10px;">
                    <span class="dashicons dashicons-admin-page"></span>
                </button>
            </div>
        </p>
        <p style="margin:8px 0;">
            <button id="save-slide" class="button button-primary" style="background:#28a745;border:none;padding:10px 20px;border-radius:4px;color:#fff;font-weight:600;"><?php esc_html_e('Save Slide', 'slide-crafter-reborn'); ?></button>
            <div id="notification-container" style="margin-top:10px;"></div>
        </p>
    </div>
    <?php
}

function slidecrafterreborn_prettify_css_for_display($css) {
    if (empty($css)) {
        return '';
    }

    // 1. On remet une règle par bloc
    $css = preg_replace('/}/', "}\n", $css);
    $css = preg_replace('/{/', " {\n    ", $css);
    $css = preg_replace('/;/', ";\n    ", $css);

    // 2. On enlève l'indentation devant les } finales
    $css = preg_replace('/\n\s*}/', "\n}", $css);

    // 3. Nettoyage des lignes vides multiples
    $css = preg_replace('/\n{3,}/', "\n\n", $css);

    return trim($css);
}

function slidecrafterreborn_save_meta($post_id) {
    if (!isset($_POST['slidecrafterreborn_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['slidecrafterreborn_nonce'])), 'slidecrafterreborn_save_slide')) {
        slidecrafterreborn_log('Nonce verification failed for slide ID ' . $post_id, 'ERROR');
        return;
    }
    if (isset($_POST['slide_title'])) {
        $title = sanitize_text_field(wp_unslash($_POST['slide_title']));
        $result = wp_update_post(['ID' => $post_id, 'post_title' => $title], true);
        if (is_wp_error($result)) {
            slidecrafterreborn_log('Fallback title save failed for slide ID ' . $post_id . ': ' . $result->get_error_message(), 'ERROR');
        } else {
            slidecrafterreborn_log('Fallback title saved for slide ID ' . $post_id . ': ' . $title, 'DEBUG');
        }
    }
}
add_action('save_post_slcr_reborn_slide', 'slidecrafterreborn_save_meta');

add_action('wp_ajax_get_slide_preview_content', function() {
    check_ajax_referer( 'slidecrafterreborn_preview_nonce', 'security_preview' );

    $source = isset($_POST['source']) ? sanitize_key(wp_unslash($_POST['source'])) : 'manual';
    if ($source === 'woo_featured' && class_exists('WooCommerce')) {
        $args = ['post_type' => 'product', 'posts_per_page' => 5, 'tax_query' => [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'featured']]];
        $query = new WP_Query($args);
        if (!$query->have_posts()) {
            $args = ['post_type' => 'product', 'posts_per_page' => 5, 'orderby' => 'date', 'order' => 'DESC'];
            $query = new WP_Query($args);
        }
        while ($query->have_posts()) : $query->the_post();
			echo '<div class="swiper-slide" style="display:flex;justify-content:center;background:#eee;padding:10px;border-radius:4px;">';
			// Appel de la même fonction commune
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contenu sécurisé dans la fonction de rendu
			echo slidecrafterreborn_render_product_preview_card(get_the_id());
			echo '</div>';
		endwhile;
		wp_reset_postdata();
    }
    wp_die();
});
