<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_slide_shortcode($atts) {
    $atts = shortcode_atts(['id' => ''], $atts, 'slidecrafterreborn_slide');
    $post_id = absint($atts['id']);
    if (!$post_id || get_post_type($post_id) !== 'slcr_reborn_slide') {
        slidecrafterreborn_log('Slide Crafter Reborn: Invalid or missing slide ID: ' . $post_id);
        return '<p>' . esc_html__('Invalid or missing slide ID.', 'slide-crafter-reborn') . '</p>';
    }

    // 1. Récupère la meta. WP la désérialise automatiquement en tableau.
    $slide_data = get_post_meta($post_id, '_slidecrafterreborn_data', true);

    // 2. Pas besoin de json_decode ! On vérifie juste si c'est un tableau valide.
    if (!is_array($slide_data) || (empty($slide_data['cards']) && ($slide_data['settings']['source_type'] ?? 'manual') === 'manual')) {
        slidecrafterreborn_log('Slide Crafter Reborn: No data or cards defined for slide ID ' . $post_id);
        return '<p>' . esc_html__('No cards defined for this slide.', 'slide-crafter-reborn') . '</p>';
    }

    $slide = $slide_data; // On renomme juste pour garder la cohérence avec la suite de ton code

    $settings = $slide['settings'] ?? [];
    $cards = $slide['cards'];
    $slides_per_view = $settings['animation_type'] === 'cube' ? 1 : ($settings['slides_per_view'] ?? 3);
    if (count($cards) < $slides_per_view) {
        $slides_per_view = count($cards);
    }
    $unique_id = 'swiper-' . wp_generate_uuid4();

    wp_enqueue_style('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . '../css/swiper-bundle.css', [], '8.4.7');
    wp_enqueue_script('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . '../js/swiper-bundle.js', [], '8.4.7', true);

    if (!empty($settings['custom_css'])) {
        $sanitized_css = slidecrafterreborn_sanitize_css($settings['custom_css']);
        if (!empty($sanitized_css)) {
            $custom_css_style = "<style>#$unique_id .swiper-slide { $sanitized_css }</style>";
        } else {
            $custom_css_style = '';
        }
    } else {
        $custom_css_style = '';
    }

    slidecrafterreborn_log('Slide Crafter Reborn: Rendering slide ID ' . $post_id . ', cards count: ' . count($cards) . ', settings: ' . json_encode($settings));

    ob_start();
    ?>
    <div class="swiper slidecrafterreborn-slider slidecrafterreborn-slider-<?php echo esc_attr($post_id); ?>" id="<?php echo esc_attr($unique_id); ?>" data-swiper-initialized="false">
        <div class="swiper-wrapper" style="display:flex;" id="swiper-wrapper-<?php echo esc_attr(wp_generate_uuid4()); ?>" aria-live="off">
            <?php
            $source_type = $settings['source_type'] ?? 'manual';
            $final_cards = [];

            if ($source_type === 'woo_featured' && class_exists('WooCommerce')) {
                $args = ['post_type' => 'product', 'posts_per_page' => 10, 'tax_query' => [['taxonomy' => 'product_visibility', 'field' => 'name', 'terms' => 'featured']]];
                $loop = new WP_Query($args);

                if (!$loop->have_posts()) {
                    $args = ['post_type' => 'product', 'posts_per_page' => 10, 'orderby' => 'date', 'order' => 'DESC'];
                    $loop = new WP_Query($args);
                }

                while ($loop->have_posts()) : $loop->the_post();
                    $final_cards[] = slidecrafterreborn_render_product_preview_card(get_the_ID());
                endwhile;
                wp_reset_postdata();

            } elseif ($source_type === 'wp_posts') {
                $valid_orderby = ['date', 'modified', 'title', 'rand'];
                $wp_post_type  = $settings['wp_post_type'] ?? 'post';
                $public_types  = array_keys(get_post_types(['public' => true]));
                if (!in_array($wp_post_type, $public_types, true)) {
                    $wp_post_type = 'post';
                }
                $args = [
                    'post_type'      => $wp_post_type,
                    'posts_per_page' => min(absint($settings['wp_posts_count'] ?? 5), 10),
                    'orderby'        => in_array($settings['wp_posts_orderby'] ?? 'date', $valid_orderby, true) ? $settings['wp_posts_orderby'] : 'date',
                    'order'          => ($settings['wp_posts_order'] ?? 'DESC') === 'ASC' ? 'ASC' : 'DESC',
                    'post_status'    => 'publish',
                ];
                if (!empty($settings['wp_posts_category']) && $wp_post_type === 'post') {
                    $args['category_name'] = sanitize_text_field($settings['wp_posts_category']);
                }
                $loop = new WP_Query($args);
                while ($loop->have_posts()) : $loop->the_post();
                    $final_cards[] = slidecrafterreborn_render_post_preview_card(get_the_ID());
                endwhile;
                wp_reset_postdata();

            } else {
                $final_cards = $cards;
            }

            foreach ($final_cards as $index => $card_content): ?>
                <div class="swiper-slide" style="display:flex;justify-content:center;" role="group">
                    <?php echo wp_kses_post($card_content); ?>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="swiper-pagination slidecrafterreborn-pagination active-bullet-gold" style="display:<?php echo esc_attr(($settings['pagination'] ?? true) ? 'block' : 'none'); ?>;margin-top:10px;"></div>
        <div class="swiper-button-prev" style="display:<?php echo esc_attr(($settings['navigation'] ?? false) ? 'block' : 'none'); ?>;"></div>
        <div class="swiper-button-next" style="display:<?php echo esc_attr(($settings['navigation'] ?? false) ? 'block' : 'none'); ?>;"></div>
    </div>
    <?php // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    echo $custom_css_style; ?>
    <style>
        #<?php echo esc_attr($unique_id); ?>.slidecrafterreborn-slider {
            padding:20px;background:#fafafa;border-radius:8px;box-shadow:0 2px 4px rgba(0,0,0,0.1);
        }
        #<?php echo esc_attr($unique_id); ?> .swiper-pagination-bullet-active {
            background:gold;
        }
        #<?php echo esc_attr($unique_id); ?> .swiper-slide {
            text-align:center;display:flex;justify-content:center;align-items:center;
        }
        #<?php echo esc_attr($unique_id); ?> .swiper-wrapper {
            display:flex;
        }
        #<?php echo esc_attr($unique_id); ?> .swiper-button-prev,
        #<?php echo esc_attr($unique_id); ?> .swiper-button-next {
            color:gold;background:rgba(0,0,0,0.5);border-radius:50%;width:40px;height:40px;opacity:1;transition:opacity 0.3s;z-index:10;
        }
        #<?php echo esc_attr($unique_id); ?> .swiper-button-prev:hover,
        #<?php echo esc_attr($unique_id); ?> .swiper-button-next:hover {
            opacity:0.8;
        }
        @media (max-width:768px) {
            #<?php echo esc_attr($unique_id); ?> .swiper-slide {
                width:300px;
            }
        }
    </style>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            function initSwiper() {
                var swiperContainer = document.getElementById('<?php echo esc_js($unique_id); ?>');
                if (swiperContainer && swiperContainer.getAttribute('data-swiper-initialized') === 'false') {
                    swiperContainer.setAttribute('data-swiper-initialized', 'true');
                }
                if (typeof Swiper === 'undefined') {
                    console.error('Swiper is not loaded for frontend, retrying...');
                    setTimeout(initSwiper, 100);
                    return;
                }
                new Swiper('#<?php echo esc_js($unique_id); ?>', {
                    slidesPerView: <?php echo esc_js($slides_per_view); ?>,
                    slidesPerGroup: 1,
                    spaceBetween: <?php echo esc_js($settings['space_between'] ?? 20); ?>,
                    loop: <?php echo ($settings['loop'] ?? true) ? 'true' : 'false'; ?>,
                    loopAdditionalSlides: 1,
                    initialSlide: 0,
                    watchOverflow: true,
                    watchSlidesProgress: true,
                    preventClicks: false,
                    updateOnWindowResize: true,
                    observer: true,
                    observeParents: true,
                    effect: '<?php echo esc_js($settings['animation_type'] ?? 'slide'); ?>',
                    pagination: <?php echo ($settings['pagination'] ?? true) ? "{ el: '#" . esc_js($unique_id) . " .slidecrafterreborn-pagination', clickable: true }" : 'false'; ?>,
                    navigation: <?php echo ($settings['navigation'] ?? false) ? "{ nextEl: '#" . esc_js($unique_id) . " .swiper-button-next', prevEl: '#" . esc_js($unique_id) . " .swiper-button-prev' }" : 'false'; ?>,
                    autoplay: <?php echo ($settings['autoplay'] ?? true) ? "{ delay: " . esc_js($settings['transition_speed'] ?? 3000) . ", disableOnInteraction: false, pauseOnMouseEnter: false }" : 'false'; ?>,
                    cubeEffect: { shadow: false, slideShadows: false },
                    fadeEffect: { crossFade: true },
                    breakpoints: {
                        480: { slidesPerView: 1, spaceBetween: 10 },
                        768: { slidesPerView: 2, spaceBetween: 15 },
                        1024: { slidesPerView: <?php echo esc_js($slides_per_view); ?>, spaceBetween: <?php echo esc_js($settings['space_between'] ?? 20); ?> }
                    }
                });
            }
            initSwiper();
        });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('slidecrafterreborn_slide', 'slidecrafterreborn_slide_shortcode');
