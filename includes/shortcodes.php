<?php
if (!defined('ABSPATH')) exit;

function slidecrafterreborn_slide_shortcode($atts) {
    $atts = shortcode_atts(['id' => ''], $atts, 'slidecrafterreborn_slide');
    $post_id = absint($atts['id']);
    if (!$post_id || get_post_type($post_id) !== 'slcr_reborn_slide') {
        error_log('Slide Crafter Reborn: Invalid or missing slide ID: ' . $post_id);
        return '<p>' . esc_html__('Invalid or missing slide ID.', 'slide-crafter-reborn') . '</p>';
    }

    $slide_data = get_option('slidecrafterreborn_slide_' . $post_id);
    if (!$slide_data) {
        error_log('Slide Crafter Reborn: Slide not found for ID: ' . $post_id);
        return '<p>' . esc_html__('Slide not found.', 'slide-crafter-reborn') . '</p>';
    }

    $slide = json_decode($slide_data, true);
    if (!$slide || !isset($slide['cards']) || empty($slide['cards'])) {
        error_log('Slide Crafter Reborn: No cards defined for slide ID ' . $post_id);
        return '<p>' . esc_html__('No cards defined for this slide.', 'slide-crafter-reborn') . '</p>';
    }

    $settings = $slide['settings'] ?? [];
    $cards = $slide['cards'];
    error_log('Slide Crafter Reborn: Rendering slide ID ' . $post_id . ', cards count: ' . count($cards) . ', settings: ' . json_encode($settings));

    wp_enqueue_style('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . '../css/swiper-bundle.css', [], '1.0.0');
    wp_enqueue_script('slidecrafterreborn-swiper', plugin_dir_url(__FILE__) . '../js/swiper-bundle.js', [], '1.0.0', true);
    wp_enqueue_script('slidecrafterreborn-frontend', plugin_dir_url(__FILE__) . '../js/frontend.js', ['slidecrafterreborn-swiper'], '1.0.0', true);
    $unique_id = 'swiper-' . wp_generate_uuid4();

    $slides_per_view = $settings['animation_type'] === 'cube' ? 1 : ($settings['slides_per_view'] ?? 2);
    if (count($cards) < $slides_per_view) {
        $slides_per_view = count($cards);
    }

    ob_start();
    ?>
    <div class="swiper slidecrafterreborn-slider slidecrafterreborn-slider-<?php echo esc_attr($post_id); ?>" id="<?php echo esc_attr($unique_id); ?>" data-swiper-initialized="false">
        <div class="swiper-wrapper" style="display:flex;">
            <?php foreach ($cards as $index => $card): ?>
                <div class="swiper-slide" style="display:flex;justify-content:center;"><?php echo wp_kses_post($card); ?></div>
            <?php endforeach; ?>
        </div>
        <div class="swiper-pagination slidecrafterreborn-pagination active-bullet-gold" style="display:<?php echo esc_attr(($settings['pagination'] ?? true) ? 'block' : 'none'); ?>;margin-top:10px;"></div>
        <div class="swiper-button-prev" style="display:<?php echo esc_attr(($settings['navigation'] ?? false) ? 'block' : 'none'); ?>;"></div>
        <div class="swiper-button-next" style="display:<?php echo esc_attr(($settings['navigation'] ?? false) ? 'block' : 'none'); ?>;"></div>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('slidecrafterreborn_slide', 'slidecrafterreborn_slide_shortcode');
