<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_slide_shortcode($atts) {
    $atts = shortcode_atts(['id' => ''], $atts, 'slidecrafterreborn_slide');
    $post_id = absint($atts['id']);

    if (!$post_id || get_post_type($post_id) !== 'slcr_reborn_slide') {
        return '<p>' . esc_html__('Invalid or missing slide ID.', 'slide-crafter-reborn') . '</p>';
    }

    $slide_data = get_option('slidecrafterreborn_slide_' . $post_id);
    if (!$slide_data) return '<p>' . esc_html__('Slide not found.', 'slide-crafter-reborn') . '</p>';

    $slide = json_decode($slide_data, true);
    if (!$slide || empty($slide['cards'])) return '<p>' . esc_html__('No cards defined for this slide.', 'slide-crafter-reborn') . '</p>';

    $settings = $slide['settings'] ?? [];
    $cards    = $slide['cards'];

    $slides_per_view = ($settings['animation_type'] ?? 'slide') === 'cube' ? 1 : ($settings['slides_per_view'] ?? 3);
    if (count($cards) < $slides_per_view) $slides_per_view = count($cards);

    $unique_id = 'swiper-' . wp_generate_uuid4();

    wp_enqueue_style('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . '../css/swiper-bundle.css', [], '8.4.7');
    wp_enqueue_script('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . '../js/swiper-bundle.js', [], '8.4.ConcurrentLinkedDeque4.7', true);

    // CORRECTION CSS : appliqué au conteneur
    $custom_css = '';
    if (!empty($settings['custom_css'])) {
        $css = str_replace(
            ['body ', 'html ', 'body>', 'html>'],
            ['#' . $unique_id . ' ', '#' . $unique_id . ' ', '#' . $unique_id . '>', '#' . $unique_id . '>'],
            $settings['custom_css']
        );
        $css = preg_replace('/^\s*body\s*\{.*?\}\s*/is', '', $css);
        $sanitized = slidecrafterreborn_sanitize_css($css);
        if ($sanitized) $custom_css = "<style>#{$unique_id} { {$sanitized} }</style>";
    }

    ob_start();
    ?>
    <div class="swiper slidecrafterreborn-slider slidecrafterreborn-slider-<?php echo esc_attr($post_id); ?>"
         id="<?php echo esc_attr($unique_id); ?>"
         data-swiper-initialized="false">

        <div class="swiper-wrapper">
            <?php foreach ($cards as $index => $card) : ?>
                <div class="swiper-slide"
                     style="display:flex;justify-content:center;align-items:center;">
                    <?php echo wp_kses_post(slidecrafterreborn_unescape_html($card)); ?>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($settings['pagination'])) : ?>
            <div class="swiper-pagination slidecrafterreborn-pagination active-bullet-gold"></div>
        <?php endif; ?>

        <?php if (!empty($settings['navigation'])) : ?>
            <div class="swiper-button-prev"></div>
            <div class="swiper-button-next"></div>
        <?php endif; ?>
    </div>

    <?php echo $custom_css; ?>

    <style>
        #<?php echo esc_attr($unique_id); ?>.slidecrafterreborn-slider {
            padding:20px;
            background:#fafafa;
            border-radius:8px;
            box-shadow:0 2px 4px rgba(0,0,0,0.1);
            overflow:hidden;
        }
        #<?php echo esc_attr($unique_id); ?> .swiper-pagination-bullet-active { background:gold; }
        #<?php echo esc_attr($unique_id); ?> .swiper-button-prev,
        #<?php echo esc_attr($unique_id); ?> .swiper-button-next {
            color:gold;
            background:rgba(0,0,0,0.5);
            border-radius:50%;
            width:40px;
            height:40px;
        }
    </style>

    <!-- LE SCRIPT MANQUANT — C’EST LUI QUI FAIT TOUT DÉFILER -->
    <script>
    document.addEventListener('DOMContentLoaded', function () {
        const container = document.getElementById('<?php echo esc_js($unique_id); ?>');
        if (!container || container.getAttribute('data-swiper-initialized') === 'true') return;

        container.setAttribute('data-swiper-initialized', 'true');

        if (typeof Swiper === 'undefined') {
            console.error('Swiper non chargé');
            return;
        }

        new Swiper('#<?php echo esc_js($unique_id); ?>', {
            slidesPerView: <?php echo esc_js($slides_per_view); ?>,
            spaceBetween: <?php echo esc_js($settings['space_between'] ?? 20); ?>,
            loop: <?php echo (!empty($settings['loop'])) ? 'true' : 'false'; ?>,
            autoplay: <?php echo (!empty($settings['autoplay'])) ? '{ delay: ' . esc_js($settings['transition_speed'] ?? 3000) . ' }' : 'false'; ?>,
            pagination: <?php echo (!empty($settings['pagination'])) ? "{ el: '#" . esc_js($unique_id) . " .swiper-pagination', clickable: true }" : 'false'; ?>,
            navigation: <?php echo (!empty($settings['navigation'])) ? "{ nextEl: '#" . esc_js($unique_id) . " .swiper-button-next', prevEl: '#" . esc_js($unique_id) . " .swiper-button-prev' }" : 'false'; ?>,
            effect: '<?php echo esc_js($settings['animation_type'] ?? 'slide'); ?>',
            breakpoints: {
                480: { slidesPerView: 1, spaceBetween: 10 },
                768: { slidesPerView: 2, spaceBetween: 15 },
                1024: { slidesPerView: <?php echo esc_js($slides_per_view); ?>, spaceBetween: <?php echo esc_js($settings['space_between'] ?? 20); ?> }
            }
        });
    });
    </script>
    <?php
    return ob_get_clean();
}
add_shortcode('slidecrafterreborn_slide', 'slidecrafterreborn_slide_shortcode');