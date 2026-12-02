<?php
/**
 * Front-end rendering: shortcode, block callback and the shared renderer that
 * also powers the live preview in the editor (so what you see is what you get).
 */
if (!defined('ABSPATH')) exit;

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_register_frontend_assets() {
    $url = SLIDECRAFTERREBORN_URL;

    wp_register_style('slidecrafterreborn-swiper', $url . 'css/swiper-bundle.min.css', [], '11.2.10');
    wp_register_style('slidecrafterreborn-frontend', $url . 'css/frontend.css', ['slidecrafterreborn-swiper'], SLIDECRAFTERREBORN_VERSION);
    wp_register_script('slidecrafterreborn-swiper', $url . 'js/swiper-bundle.min.js', [], '11.2.10', true);
    wp_register_script('slidecrafterreborn-frontend', $url . 'js/frontend.js', ['slidecrafterreborn-swiper'], SLIDECRAFTERREBORN_VERSION, true);

    wp_localize_script('slidecrafterreborn-frontend', 'slidecrafterrebornFront', slidecrafterreborn_front_i18n());
}
add_action('init', 'slidecrafterreborn_register_frontend_assets', 5);

function slidecrafterreborn_front_i18n() {
    return [
        'prev'      => __('Previous slide', 'slide-crafter-reborn'),
        'next'      => __('Next slide', 'slide-crafter-reborn'),
        'first'     => __('This is the first slide', 'slide-crafter-reborn'),
        'last'      => __('This is the last slide', 'slide-crafter-reborn'),
        /* translators: {{index}} is replaced by the slide number. */
        'bullet'    => __('Go to slide {{index}}', 'slide-crafter-reborn'),
        /* translators: {{index}} = current slide, {{slidesLength}} = total number of slides. */
        'slideLabel' => __('{{index}} / {{slidesLength}}', 'slide-crafter-reborn'),
        'slide'     => __('slide', 'slide-crafter-reborn'),
        'pause'     => __('Pause autoplay', 'slide-crafter-reborn'),
        'play'      => __('Start autoplay', 'slide-crafter-reborn'),
    ];
}

function slidecrafterreborn_enqueue_frontend_assets() {
    wp_enqueue_style('slidecrafterreborn-frontend');
    wp_enqueue_script('slidecrafterreborn-frontend');
}

/* -------------------------------------------------------------------------
 * Dynamic cards (WordPress posts / WooCommerce products)
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_arrow_svg($dir = 'next') {
    $path = $dir === 'prev' ? 'M15 5l-7 7 7 7' : 'M9 5l7 7-7 7';
    return '<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="' . $path . '"/></svg>';
}

function slidecrafterreborn_render_post_card($post, $settings = []) {
    $post      = get_post($post);
    if (!$post) {
        return '';
    }
    $title     = get_the_title($post);
    $permalink = get_permalink($post);
    $thumb_id  = get_post_thumbnail_id($post);
    $label     = !empty($settings['button_label']) ? $settings['button_label'] : __('Read more', 'slide-crafter-reborn');

    if ($thumb_id) {
        $media = wp_get_attachment_image($thumb_id, 'medium_large', false, ['class' => 'scr-card__img', 'alt' => wp_strip_all_tags($title)]);
    } else {
        $media = '';
    }
    $media_html = $media !== ''
        ? $media
        : '<span class="scr-card__placeholder" aria-hidden="true"></span>';

    $excerpt = '';
    if (!isset($settings['show_excerpt']) || $settings['show_excerpt']) {
        $excerpt = wp_trim_words(wp_strip_all_tags(get_the_excerpt($post)), 22, '…');
    }

    $html  = '<article class="scr-card scr-card--post">';
    $html .= '<a class="scr-card__link" href="' . esc_url($permalink) . '">';
    $html .= '<div class="scr-card__media">' . $media_html . '</div>';
    $html .= '<div class="scr-card__body">';
    $html .= '<h3 class="scr-card__title">' . esc_html($title) . '</h3>';
    if ($excerpt !== '') {
        $html .= '<p class="scr-card__excerpt">' . esc_html($excerpt) . '</p>';
    }
    $html .= '<span class="scr-card__cta">' . esc_html($label) . '<span aria-hidden="true"> →</span></span>';
    $html .= '</div></a></article>';

    return $html;
}

function slidecrafterreborn_render_product_card($post, $settings = []) {
    if (!function_exists('wc_get_product')) {
        return '';
    }
    $product = wc_get_product($post);
    if (!$product) {
        return '';
    }
    $title = $product->get_name();
    $img   = $product->get_image('woocommerce_thumbnail', ['class' => 'scr-card__img', 'alt' => wp_strip_all_tags($title)]);
    $label = !empty($settings['button_label']) ? $settings['button_label'] : __('View product', 'slide-crafter-reborn');

    $html  = '<article class="scr-card scr-card--product">';
    $html .= '<a class="scr-card__link" href="' . esc_url($product->get_permalink()) . '">';
    $html .= '<div class="scr-card__media">' . ($img ? $img : '<span class="scr-card__placeholder" aria-hidden="true"></span>');
    if ($product->is_on_sale()) {
        $html .= '<span class="scr-card__badge">' . esc_html__('Sale', 'slide-crafter-reborn') . '</span>';
    }
    $html .= '</div><div class="scr-card__body">';
    $html .= '<h3 class="scr-card__title">' . esc_html($title) . '</h3>';
    $html .= '<div class="scr-card__price">' . wp_kses_post($product->get_price_html()) . '</div>';
    $html .= '<span class="scr-card__cta">' . esc_html($label) . '<span aria-hidden="true"> →</span></span>';
    $html .= '</div></a></article>';

    return $html;
}

/**
 * Build the list of card HTML strings for a slide, whatever its data source.
 *
 * @return string[]
 */
function slidecrafterreborn_collect_cards($slide) {
    $settings = $slide['settings'];
    $source   = $settings['source_type'];

    if ($source === 'woo_featured' && class_exists('WooCommerce')) {
        $args = [
            'post_type'           => 'product',
            'post_status'         => 'publish',
            'posts_per_page'      => $settings['wp_posts_count'],
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
            // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- single indexed taxonomy lookup, capped at a few posts.
            'tax_query'           => [
                'relation' => 'AND',
                [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'name',
                    'terms'    => 'featured',
                ],
                [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'name',
                    'terms'    => 'exclude-from-catalog',
                    'operator' => 'NOT IN',
                ],
            ],
        ];
        $query = new WP_Query($args);
        if (!$query->have_posts()) {
            unset($args['tax_query'][0]);
            $args['tax_query'] = array_values($args['tax_query']);
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
            $query = new WP_Query($args);
        }
        $cards = [];
        foreach ($query->posts as $p) {
            $cards[] = slidecrafterreborn_render_product_card($p, $settings);
        }
        return array_values(array_filter($cards));
    }

    if ($source === 'wp_posts') {
        $post_type = $settings['wp_post_type'];
        if (!in_array($post_type, array_keys(get_post_types(['public' => true])), true)) {
            $post_type = 'post';
        }
        $args = [
            'post_type'           => $post_type,
            'post_status'         => 'publish',
            'posts_per_page'      => $settings['wp_posts_count'],
            'orderby'             => $settings['wp_posts_orderby'],
            'order'               => $settings['wp_posts_order'],
            'has_password'        => false,
            'no_found_rows'       => true,
            'ignore_sticky_posts' => true,
        ];
        if ($settings['wp_posts_category'] !== '' && $post_type === 'post') {
            $args['category_name'] = $settings['wp_posts_category'];
        }
        if ($settings['wp_posts_exclude_current'] && is_singular()) {
            $args['post__not_in'] = [get_queried_object_id()]; // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- one ID, small capped query.
        }
        $query = new WP_Query($args);
        $cards = [];
        foreach ($query->posts as $p) {
            $cards[] = slidecrafterreborn_render_post_card($p, $settings);
        }
        return $cards;
    }

    $cards = [];
    foreach ($slide['cards'] as $card) {
        $card = slidecrafterreborn_unescape_html($card);
        if (trim($card) !== '') {
            $cards[] = $card;
        }
    }
    return $cards;
}

/* -------------------------------------------------------------------------
 * The renderer
 * ---------------------------------------------------------------------- */

/**
 * Render a slider.
 *
 * @param array $slide {id, title, cards, settings}. Settings must already be normalised.
 * @param array $args  {dom_id: string, class: string, preview: bool}
 * @return string HTML
 */
function slidecrafterreborn_render_slider($slide, $args = []) {
    $args     = wp_parse_args($args, ['dom_id' => '', 'class' => '', 'preview' => false]);
    $settings = $slide['settings'];
    $cards    = apply_filters('slidecrafterreborn_cards', slidecrafterreborn_collect_cards($slide), $slide);

    if (empty($cards)) {
        $message = $settings['source_type'] === 'manual'
            ? __('No cards defined for this slide.', 'slide-crafter-reborn')
            : __('Nothing to display yet.', 'slide-crafter-reborn');
        if ($args['preview'] || current_user_can('edit_posts')) {
            return '<p class="scr-empty">' . esc_html($message) . '</p>';
        }
        return '';
    }

    $count   = count($cards);
    $spv     = slidecrafterreborn_effective_spv($settings, $count);
    $dom_id  = $args['dom_id'] !== '' ? sanitize_html_class($args['dom_id']) : wp_unique_id('scr-');
    $label   = !empty($slide['title']) ? $slide['title'] : sprintf(
        /* translators: %d: slide ID */
        __('Slide %d', 'slide-crafter-reborn'),
        $slide['id']
    );

    $config = [
        'effect'     => $settings['animation_type'],
        'spv'        => $spv,
        'gap'        => (int) $settings['space_between'],
        'loop'       => (bool) $settings['loop'],
        'autoplay'   => (bool) $settings['autoplay'],
        'delay'      => (int) $settings['transition_speed'],
        'pauseHover' => (bool) $settings['autoplay_pause_hover'],
        'navigation' => (bool) $settings['navigation'],
        'pagination' => (bool) $settings['pagination'],
        'count'      => $count,
    ];
    $config = apply_filters('slidecrafterreborn_slider_config', $config, $slide);

    $classes = [
        'scr-slider',
        'slidecrafterreborn-slider',
        'slidecrafterreborn-slider-' . (int) $slide['id'],
        'scr-look-' . $settings['look'],
        'scr-align-' . $settings['align'],
        'scr-effect-' . $settings['animation_type'],
    ];
    if ($args['class'] !== '') {
        foreach (preg_split('/\s+/', $args['class']) as $extra) {
            $classes[] = sanitize_html_class($extra);
        }
    }

    $style  = '--scr-gap:' . (int) $settings['space_between'] . 'px;';
    $style .= '--scr-spv:' . $spv[0] . ';--scr-spv-t:' . $spv[1] . ';--scr-spv-m:' . $spv[2] . ';';
    if ($settings['accent'] !== '') {
        $style .= '--scr-accent:' . $settings['accent'] . ';';
    }

    $custom_css = '';
    if ($settings['custom_css'] !== '') {
        $custom_css = slidecrafterreborn_sanitize_css($settings['custom_css'], $dom_id);
    }

    $first_visible = max($spv);

    ob_start();
    ?>
<div id="<?php echo esc_attr($dom_id); ?>" class="<?php echo esc_attr(implode(' ', array_filter($classes))); ?>" style="<?php echo esc_attr($style); ?>" data-scr="<?php echo esc_attr(wp_json_encode($config)); ?>" data-swiper-initialized="false" role="region" aria-roledescription="carousel" aria-label="<?php echo esc_attr($label); ?>">
    <div class="scr-slider__stage">
        <div class="swiper scr-slider__viewport">
            <div class="swiper-wrapper">
                <?php foreach ($cards as $index => $card) :
                    $loading = $index < $first_visible ? 'eager' : 'lazy';
                    ?>
                    <div class="swiper-slide"><?php echo wp_kses(slidecrafterreborn_add_img_loading($card, $loading), slidecrafterreborn_card_allowed_html()); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- sanitised right here ?></div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php if ($settings['navigation'] && $count > 1) : ?>
            <button type="button" class="swiper-button-prev scr-nav scr-nav--prev" aria-label="<?php esc_attr_e('Previous slide', 'slide-crafter-reborn'); ?>"><?php echo slidecrafterreborn_arrow_svg('prev'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
            <button type="button" class="swiper-button-next scr-nav scr-nav--next" aria-label="<?php esc_attr_e('Next slide', 'slide-crafter-reborn'); ?>"><?php echo slidecrafterreborn_arrow_svg('next'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></button>
        <?php endif; ?>
    </div>
    <?php if ($count > 1 && ($settings['pagination'] || ($settings['autoplay'] && $settings['autoplay_button']))) : ?>
        <div class="scr-slider__controls">
            <?php if ($settings['autoplay'] && $settings['autoplay_button']) : ?>
                <button type="button" class="scr-autoplay-toggle" data-state="playing" aria-label="<?php esc_attr_e('Pause autoplay', 'slide-crafter-reborn'); ?>">
                    <svg class="scr-icon-pause" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5v14M16 5v14"/></svg>
                    <svg class="scr-icon-play" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M8 5.5v13l11-6.5z"/></svg>
                </button>
            <?php endif; ?>
            <?php if ($settings['pagination']) : ?>
                <div class="swiper-pagination scr-pagination slidecrafterreborn-pagination"></div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
<?php if ($custom_css !== '') : ?>
<style id="<?php echo esc_attr($dom_id); ?>-css"><?php echo $custom_css; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- whitelisted properties, stripped values ?></style>
<?php endif; ?>
    <?php
    return ob_get_clean();
}

/* -------------------------------------------------------------------------
 * Shortcode + block
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_slide_shortcode($atts) {
    $atts    = shortcode_atts(['id' => '', 'class' => ''], $atts, 'slidecrafterreborn_slide');
    $post_id = absint($atts['id']);

    if (!$post_id || get_post_type($post_id) !== 'slcr_reborn_slide') {
        slidecrafterreborn_log('Invalid or missing slide ID: ' . $post_id, 'WARNING');
        return current_user_can('edit_posts')
            ? '<p class="scr-empty">' . esc_html__('Invalid or missing slide ID.', 'slide-crafter-reborn') . '</p>'
            : '';
    }
    // Drafts, trashed or private slides are never shown to visitors who cannot edit them.
    if (get_post_status($post_id) !== 'publish' && !current_user_can('edit_post', $post_id)) {
        return '';
    }

    $slide = slidecrafterreborn_get_slide($post_id);
    slidecrafterreborn_enqueue_frontend_assets();

    return slidecrafterreborn_render_slider($slide, ['class' => $atts['class']]);
}
add_shortcode('slidecrafterreborn_slide', 'slidecrafterreborn_slide_shortcode');

function slidecrafterreborn_render_block($attributes) {
    $id = isset($attributes['slideId']) ? absint($attributes['slideId']) : 0;
    if (!$id) {
        return '';
    }
    $html = slidecrafterreborn_slide_shortcode(['id' => $id]);
    if ($html === '') {
        return '';
    }
    $wrapper = function_exists('get_block_wrapper_attributes') ? get_block_wrapper_attributes() : 'class="wp-block-slide-crafter-reborn-slider"';
    return '<div ' . $wrapper . '>' . $html . '</div>';
}
