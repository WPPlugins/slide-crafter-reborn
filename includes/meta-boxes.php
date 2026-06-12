<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_render_post_preview_card($post_id) {
    $title     = get_the_title($post_id);
    $permalink = get_permalink($post_id);
    $thumb     = get_the_post_thumbnail_url($post_id, 'medium');
    $excerpt   = get_the_excerpt($post_id);
    if (strlen($excerpt) > 120) {
        $excerpt = substr($excerpt, 0, 117) . '...';
    }

    $img_html = $thumb
        ? '<img src="' . esc_url($thumb) . '" style="width:100%;height:150px;object-fit:cover;display:block;border-radius:4px 4px 0 0;">'
        : '<div style="width:100%;height:80px;background:#e2e8f0;display:flex;align-items:center;justify-content:center;border-radius:4px 4px 0 0;"><span style="color:#94a3b8;font-size:12px;">' . esc_html__('No image', 'slide-crafter-reborn') . '</span></div>';

    $html  = '<div style="text-align:left;width:100%;background:#fff;border:1px solid #e2e8f0;border-radius:6px;overflow:hidden;box-shadow:0 1px 3px rgba(0,0,0,.08);">';
    $html .= '<a href="' . esc_url($permalink) . '" target="_blank" style="text-decoration:none;color:inherit;display:block;">';
    $html .= $img_html;
    $html .= '<div style="padding:10px;">';
    $html .= '<h4 style="margin:0 0 6px;font-size:13px;font-weight:700;color:#1e293b;line-height:1.4;">' . esc_html($title) . '</h4>';
    if ($excerpt) {
        $html .= '<p style="margin:0 0 8px;font-size:11px;color:#64748b;line-height:1.5;">' . esc_html($excerpt) . '</p>';
    }
    $html .= '<span style="display:inline-block;background:#0073aa;color:#fff;padding:3px 9px;border-radius:3px;font-size:11px;font-weight:600;">' . esc_html__('Read More', 'slide-crafter-reborn') . '</span>';
    $html .= '</div></a></div>';

    return $html;
}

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
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contenu sécurisé dans la fonction de rendu
					$preview_cards[] = slidecrafterreborn_render_product_preview_card(get_the_id());
				endwhile;
					wp_reset_postdata();
                } elseif ($source_type === 'wp_posts') {
                    $wp_post_type = $settings['wp_post_type'] ?? 'post';
                    $public_types = array_keys(get_post_types(['public' => true]));
                    if (!in_array($wp_post_type, $public_types, true)) {
                        $wp_post_type = 'post';
                    }
                    $valid_orderby = ['date', 'modified', 'title', 'rand'];
                    $q_args = [
                        'post_type'      => $wp_post_type,
                        'posts_per_page' => min(absint($settings['wp_posts_count'] ?? 5), 10),
                        'orderby'        => in_array($settings['wp_posts_orderby'] ?? 'date', $valid_orderby, true) ? $settings['wp_posts_orderby'] : 'date',
                        'order'          => ($settings['wp_posts_order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC',
                        'post_status'    => 'publish',
                    ];
                    if (!empty($settings['wp_posts_category']) && $wp_post_type === 'post') {
                        $q_args['category_name'] = sanitize_text_field($settings['wp_posts_category']);
                    }
                    $query = new WP_Query($q_args);
                    while ($query->have_posts()) : $query->the_post();
                        // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
                        $preview_cards[] = slidecrafterreborn_render_post_preview_card(get_the_id());
                    endwhile;
                    wp_reset_postdata();
                    if (empty($preview_cards)) {
                        $preview_cards = ['<p style="color:#64748b;font-size:13px;padding:10px;">' . esc_html__('No posts found.', 'slide-crafter-reborn') . '</p>'];
                    }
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
    <?php if ( slidecrafterreborn_ai_is_available() ) : ?>
    <div id="scr-ai-panel" style="margin-bottom:18px;padding:18px 20px;background:linear-gradient(135deg,#1a1a2e 0%,#16213e 60%,#0f3460 100%);border-radius:10px;box-shadow:0 4px 18px rgba(15,52,96,.35);">
        <div style="display:flex;align-items:center;gap:10px;margin-bottom:12px;">
            <span style="font-size:22px;">&#10024;</span>
            <div>
                <strong style="color:#e2e8f0;font-size:15px;display:block;"><?php esc_html_e( 'Generate cards with AI', 'slide-crafter-reborn' ); ?></strong>
                <span style="color:#94a3b8;font-size:12px;"><?php esc_html_e( 'Describe your slider in plain language — the AI writes the HTML cards for you.', 'slide-crafter-reborn' ); ?></span>
            </div>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:flex-end;">
            <div style="flex:1;min-width:200px;">
                <label for="scr-ai-prompt" style="display:block;color:#94a3b8;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:5px;">
                    <?php esc_html_e( 'What should be in the slider?', 'slide-crafter-reborn' ); ?>
                </label>
                <input type="text" id="scr-ai-prompt"
                    placeholder="<?php esc_attr_e( 'e.g. 4 cards about our best hiking boots, with image, title and short description', 'slide-crafter-reborn' ); ?>"
                    style="width:100%;padding:9px 12px;background:#0d1b2a;border:1px solid #334155;border-radius:6px;color:#e2e8f0;font-size:13px;outline:none;" />
            </div>
            <div>
                <label for="scr-ai-count" style="display:block;color:#94a3b8;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:.05em;margin-bottom:5px;">
                    <?php esc_html_e( '# of cards', 'slide-crafter-reborn' ); ?>
                </label>
                <select id="scr-ai-count" style="padding:9px 10px;background:#0d1b2a;border:1px solid #334155;border-radius:6px;color:#e2e8f0;font-size:13px;">
                    <?php for ( $i = 1; $i <= 10; $i++ ) : ?>
                        <option value="<?php echo $i; ?>" <?php selected( $i, 4 ); ?>><?php echo $i; ?></option>
                    <?php endfor; ?>
                </select>
            </div>
            <button type="button" id="scr-ai-generate"
                style="padding:9px 20px;background:linear-gradient(90deg,#6366f1,#8b5cf6);color:#fff;border:none;border-radius:6px;font-size:13px;font-weight:700;cursor:pointer;white-space:nowrap;">
                &#10024; <?php esc_html_e( 'Generate', 'slide-crafter-reborn' ); ?>
            </button>
        </div>
        <div id="scr-ai-status" style="display:none;margin-top:12px;padding:10px 14px;border-radius:6px;font-size:13px;"></div>
    </div>
    <?php else : ?>
    <div id="scr-ai-panel" style="margin-bottom:18px;padding:16px 20px;background:#fafafa;border:1px dashed #c7d2fe;border-radius:10px;display:flex;align-items:flex-start;gap:14px;">
        <span style="font-size:28px;line-height:1;">&#128268;</span>
        <div>
            <strong style="color:#3730a3;font-size:14px;display:block;margin-bottom:4px;"><?php esc_html_e( 'AI card generation is one step away', 'slide-crafter-reborn' ); ?></strong>
            <p style="color:#64748b;font-size:13px;margin:0 0 10px;"><?php esc_html_e( 'Install and activate the WordPress "AI" plugin, then go to Settings &rarr; Connectors and add an API key (OpenAI, Anthropic, or Google AI). Once that&#39;s done, come back here and a ✨ Generate button will appear to create all your slider cards from a single sentence.', 'slide-crafter-reborn' ); ?></p>
            <a href="<?php echo esc_url( admin_url( 'plugin-install.php?s=ai+wordpress&tab=search&type=term' ) ); ?>" target="_blank"
                style="display:inline-block;padding:6px 14px;background:#6366f1;color:#fff;border-radius:5px;text-decoration:none;font-size:12px;font-weight:600;">
                &#128270; <?php esc_html_e( 'Find the AI plugin', 'slide-crafter-reborn' ); ?>
            </a>
        </div>
    </div>
    <?php endif; ?>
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
    $transition_speed   = $settings['transition_speed'] ?? 3000;
    $animation_type     = $settings['animation_type'] ?? 'slide';
    $slides_per_view    = $settings['slides_per_view'] ?? 3;
    $space_between      = $settings['space_between'] ?? 20;
    $loop               = $settings['loop'] ?? true;
    $pagination         = $settings['pagination'] ?? true;
    $navigation         = $settings['navigation'] ?? false;
    $autoplay           = $settings['autoplay'] ?? false;
    $wp_post_type       = $settings['wp_post_type'] ?? 'post';
    $wp_posts_count     = min(absint($settings['wp_posts_count'] ?? 5), 10);
    $wp_posts_orderby   = $settings['wp_posts_orderby'] ?? 'date';
    $wp_posts_order     = $settings['wp_posts_order'] ?? 'DESC';
    $wp_posts_category  = $settings['wp_posts_category'] ?? '';
    slidecrafterreborn_log('Rendering settings callback for slide ID ' . $post->ID, 'DEBUG');
    ?>
    <div style="background:#fff;padding:15px;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);">
        <p style="margin:8px 0;">
           <label for="source_type" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Data Source', 'slide-crafter-reborn'); ?></label>
           <select id="source_type" name="slidecrafterreborn_settings[source_type]" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;">
               <option value="manual" <?php selected($settings['source_type'] ?? 'manual', 'manual'); ?>><?php esc_html_e('Manual (HTML)', 'slide-crafter-reborn'); ?></option>
               <option value="wp_posts" <?php selected($settings['source_type'] ?? 'manual', 'wp_posts'); ?>><?php esc_html_e('WordPress Posts (dynamic)', 'slide-crafter-reborn'); ?></option>
               <?php if (class_exists('WooCommerce')) : ?>
                   <option value="woo_featured" <?php selected($settings['source_type'] ?? 'manual', 'woo_featured'); ?>><?php esc_html_e('Featured Products (WooCommerce)', 'slide-crafter-reborn'); ?></option>
              <?php endif; ?>
           </select>
        </p>
        <div id="wp-posts-source-settings" style="display:<?php echo esc_attr(($settings['source_type'] ?? 'manual') === 'wp_posts' ? 'block' : 'none'); ?>;padding:10px;background:#f0f4f8;border-radius:4px;margin-bottom:8px;">
            <p style="margin:0 0 8px;font-size:11px;color:#64748b;font-style:italic;"><?php esc_html_e('Slides update automatically as you publish new content.', 'slide-crafter-reborn'); ?></p>
            <p style="margin:8px 0;">
                <label for="wp_post_type" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Post Type', 'slide-crafter-reborn'); ?></label>
                <select id="wp_post_type" name="slidecrafterreborn_settings[wp_post_type]" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;">
                    <?php
                    $public_types = get_post_types(['public' => true], 'objects');
                    foreach ($public_types as $type) :
                        if (in_array($type->name, ['attachment', 'slcr_reborn_slide'], true)) continue;
                    ?>
                        <option value="<?php echo esc_attr($type->name); ?>" <?php selected($wp_post_type, $type->name); ?>><?php echo esc_html($type->label); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p style="margin:8px 0;">
                <label for="wp_posts_count" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Number of Posts', 'slide-crafter-reborn'); ?></label>
                <input type="number" id="wp_posts_count" name="slidecrafterreborn_settings[wp_posts_count]" value="<?php echo esc_attr($wp_posts_count); ?>" min="1" max="10" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;" />
            </p>
            <p style="margin:8px 0;">
                <label for="wp_posts_orderby" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Order By', 'slide-crafter-reborn'); ?></label>
                <select id="wp_posts_orderby" name="slidecrafterreborn_settings[wp_posts_orderby]" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;">
                    <option value="date" <?php selected($wp_posts_orderby, 'date'); ?>><?php esc_html_e('Date Published', 'slide-crafter-reborn'); ?></option>
                    <option value="modified" <?php selected($wp_posts_orderby, 'modified'); ?>><?php esc_html_e('Date Modified', 'slide-crafter-reborn'); ?></option>
                    <option value="title" <?php selected($wp_posts_orderby, 'title'); ?>><?php esc_html_e('Title (A–Z)', 'slide-crafter-reborn'); ?></option>
                    <option value="rand" <?php selected($wp_posts_orderby, 'rand'); ?>><?php esc_html_e('Random', 'slide-crafter-reborn'); ?></option>
                </select>
            </p>
            <p style="margin:8px 0;">
                <label for="wp_posts_order" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Order', 'slide-crafter-reborn'); ?></label>
                <select id="wp_posts_order" name="slidecrafterreborn_settings[wp_posts_order]" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;">
                    <option value="DESC" <?php selected($wp_posts_order, 'DESC'); ?>><?php esc_html_e('Newest First', 'slide-crafter-reborn'); ?></option>
                    <option value="ASC" <?php selected($wp_posts_order, 'ASC'); ?>><?php esc_html_e('Oldest First', 'slide-crafter-reborn'); ?></option>
                </select>
            </p>
            <p id="wp-posts-category-field" style="margin:8px 0;display:<?php echo esc_attr($wp_post_type === 'post' ? 'block' : 'none'); ?>;">
                <label for="wp_posts_category" style="display:block;color:#333;font-weight:600;margin-bottom:5px;"><?php esc_html_e('Category (optional)', 'slide-crafter-reborn'); ?></label>
                <input type="text" id="wp_posts_category" name="slidecrafterreborn_settings[wp_posts_category]" value="<?php echo esc_attr($wp_posts_category); ?>" placeholder="<?php esc_attr_e('e.g. news', 'slide-crafter-reborn'); ?>" style="width:100%;padding:8px;border:1px solid #ccc;border-radius:4px;" />
                <small style="color:#64748b;display:block;margin-top:4px;"><?php esc_html_e('Category slug. Leave blank for all.', 'slide-crafter-reborn'); ?></small>
            </p>
        </div>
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
            // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contenu sécurisé dans la fonction de rendu
            echo slidecrafterreborn_render_product_preview_card(get_the_id());
            echo '</div>';
        endwhile;
        wp_reset_postdata();

    } elseif ($source === 'wp_posts') {
        $valid_orderby = ['date', 'modified', 'title', 'rand'];
        $post_type     = isset($_POST['wp_post_type']) ? sanitize_key(wp_unslash($_POST['wp_post_type'])) : 'post';
        $count         = isset($_POST['wp_posts_count']) ? min(absint(wp_unslash($_POST['wp_posts_count'])), 10) : 5;
        $raw_orderby   = isset($_POST['wp_posts_orderby']) ? sanitize_key(wp_unslash($_POST['wp_posts_orderby'])) : 'date';
        $raw_order     = isset($_POST['wp_posts_order']) ? strtoupper(sanitize_key(wp_unslash($_POST['wp_posts_order']))) : 'DESC';
        $category      = isset($_POST['wp_posts_category']) ? sanitize_text_field(wp_unslash($_POST['wp_posts_category'])) : '';

        $public_types = array_keys(get_post_types(['public' => true]));
        if (!in_array($post_type, $public_types, true)) {
            $post_type = 'post';
        }

        $args = [
            'post_type'      => $post_type,
            'posts_per_page' => $count,
            'orderby'        => in_array($raw_orderby, $valid_orderby, true) ? $raw_orderby : 'date',
            'order'          => $raw_order === 'ASC' ? 'ASC' : 'DESC',
            'post_status'    => 'publish',
        ];
        if (!empty($category) && $post_type === 'post') {
            $args['category_name'] = $category;
        }

        $query = new WP_Query($args);
        if ($query->have_posts()) {
            while ($query->have_posts()) : $query->the_post();
                echo '<div class="swiper-slide" style="display:flex;justify-content:center;background:#eee;padding:10px;border-radius:4px;">';
                // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Contenu sécurisé dans la fonction de rendu
                echo slidecrafterreborn_render_post_preview_card(get_the_id());
                echo '</div>';
            endwhile;
            wp_reset_postdata();
        } else {
            echo '<div class="swiper-slide" style="display:flex;justify-content:center;align-items:center;padding:20px;color:#64748b;font-size:13px;">' . esc_html__('No posts found.', 'slide-crafter-reborn') . '</div>';
        }
    }

    wp_die();
});
