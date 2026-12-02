<?php
/**
 * Settings schema, defaults and sanitizing helpers.
 *
 * Single source of truth shared by the front-end renderer, the editor and the
 * AJAX handlers, so PHP and JS can never disagree about what is valid.
 */
if (!defined('ABSPATH')) exit;

/**
 * Maximum number of manual cards per slider.
 */
function slidecrafterreborn_max_cards() {
    return max(1, (int) apply_filters('slidecrafterreborn_max_cards', 20));
}

/**
 * Available transition effects.
 * "multi" = the effect can show several cards at once.
 */
function slidecrafterreborn_effects() {
    return [
        'slide'     => ['label' => __('Slide', 'slide-crafter-reborn'),     'multi' => true],
        'fade'      => ['label' => __('Fade', 'slide-crafter-reborn'),      'multi' => false],
        'coverflow' => ['label' => __('Coverflow', 'slide-crafter-reborn'), 'multi' => true],
        'cube'      => ['label' => __('Cube', 'slide-crafter-reborn'),      'multi' => false],
        'flip'      => ['label' => __('Flip', 'slide-crafter-reborn'),      'multi' => false],
        'cards'     => ['label' => __('Stacked cards', 'slide-crafter-reborn'), 'multi' => false],
    ];
}

function slidecrafterreborn_looks() {
    return [
        'clean'   => __('Clean (no frame)', 'slide-crafter-reborn'),
        'classic' => __('Classic (framed)', 'slide-crafter-reborn'),
        'dark'    => __('Dark', 'slide-crafter-reborn'),
    ];
}

function slidecrafterreborn_aligns() {
    return [
        'stretch' => __('Same height', 'slide-crafter-reborn'),
        'center'  => __('Centered', 'slide-crafter-reborn'),
        'top'     => __('Top', 'slide-crafter-reborn'),
    ];
}

/**
 * Defaults for a brand-new slider.
 */
function slidecrafterreborn_default_settings() {
    return [
        'source_type'            => 'manual',
        'animation_type'         => 'slide',
        'slides_per_view'        => 3,
        'slides_per_view_tablet' => 2,
        'slides_per_view_mobile' => 1,
        'space_between'          => 20,
        'loop'                   => true,
        'pagination'             => true,
        'navigation'             => true,
        'autoplay'               => false,
        'transition_speed'       => 3500,
        'autoplay_pause_hover'   => true,
        'autoplay_button'        => true,
        'look'                   => 'clean',
        'align'                  => 'stretch',
        'accent'                 => '',
        'custom_css'             => '',
        'wp_post_type'           => 'post',
        'wp_posts_count'         => 6,
        'wp_posts_orderby'       => 'date',
        'wp_posts_order'         => 'DESC',
        'wp_posts_category'      => '',
        'wp_posts_exclude_current' => false,
        'show_excerpt'           => true,
        'button_label'           => '',
    ];
}

/**
 * Defaults applied to sliders saved by older versions, so that they keep
 * their original look when a new setting is missing from their data.
 */
function slidecrafterreborn_legacy_settings() {
    return array_merge(slidecrafterreborn_default_settings(), [
        'look'       => 'classic',
        'align'      => 'center',
        'navigation' => false,
        'transition_speed' => 3000,
        'wp_posts_count'   => 5,
    ]);
}

function slidecrafterreborn_to_bool($value) {
    if (is_bool($value)) {
        return $value;
    }
    if (is_string($value)) {
        return !in_array(strtolower(trim($value)), ['', '0', 'false', 'no', 'off'], true);
    }
    return !empty($value);
}

function slidecrafterreborn_clamp_int($value, $min, $max, $fallback) {
    if (!is_numeric($value)) {
        return $fallback;
    }
    return max($min, min($max, (int) $value));
}

/**
 * Cast and clamp every setting. Unknown keys are dropped.
 *
 * @param array $input Raw settings (stored data or request data, already unslashed).
 * @param array $base  Values used when a key is missing from $input.
 */
function slidecrafterreborn_clean_settings($input, $base = null) {
    $base  = is_array($base) ? $base : slidecrafterreborn_default_settings();
    $input = is_array($input) ? $input : [];
    $in    = array_merge($base, $input);

    $effects = slidecrafterreborn_effects();
    $out     = [];

    $source = isset($in['source_type']) ? sanitize_key($in['source_type']) : 'manual';
    $out['source_type'] = in_array($source, ['manual', 'wp_posts', 'woo_featured'], true) ? $source : 'manual';

    $effect = isset($in['animation_type']) ? sanitize_key($in['animation_type']) : 'slide';
    $out['animation_type'] = isset($effects[$effect]) ? $effect : 'slide';

    $desktop = slidecrafterreborn_clamp_int($in['slides_per_view'], 1, 6, 3);
    $out['slides_per_view'] = $desktop;
    // Sliders saved before 2.0 have no tablet/mobile value: derive the old behaviour (2 then 1).
    $out['slides_per_view_tablet'] = array_key_exists('slides_per_view_tablet', $input)
        ? slidecrafterreborn_clamp_int($in['slides_per_view_tablet'], 1, 6, min($desktop, 2))
        : min($desktop, 2);
    $out['slides_per_view_mobile'] = array_key_exists('slides_per_view_mobile', $input)
        ? slidecrafterreborn_clamp_int($in['slides_per_view_mobile'], 1, 6, 1)
        : 1;

    $out['space_between']    = slidecrafterreborn_clamp_int($in['space_between'], 0, 100, 20);
    $out['transition_speed'] = slidecrafterreborn_clamp_int($in['transition_speed'], 300, 60000, 3500);

    foreach (['loop', 'pagination', 'navigation', 'autoplay', 'autoplay_pause_hover', 'autoplay_button', 'show_excerpt', 'wp_posts_exclude_current'] as $key) {
        $out[$key] = slidecrafterreborn_to_bool($in[$key]);
    }

    $looks = slidecrafterreborn_looks();
    $look  = isset($in['look']) ? sanitize_key($in['look']) : 'clean';
    $out['look'] = isset($looks[$look]) ? $look : 'clean';

    $aligns = slidecrafterreborn_aligns();
    $align  = isset($in['align']) ? sanitize_key($in['align']) : 'stretch';
    $out['align'] = isset($aligns[$align]) ? $align : 'stretch';

    $accent = isset($in['accent']) ? sanitize_hex_color((string) $in['accent']) : '';
    $out['accent'] = $accent ? $accent : '';

    $out['custom_css'] = isset($in['custom_css']) ? wp_strip_all_tags((string) $in['custom_css']) : '';

    $out['wp_post_type']      = isset($in['wp_post_type']) ? sanitize_key($in['wp_post_type']) : 'post';
    $out['wp_posts_count']    = slidecrafterreborn_clamp_int($in['wp_posts_count'], 1, 20, 6);
    $orderby = isset($in['wp_posts_orderby']) ? sanitize_key($in['wp_posts_orderby']) : 'date';
    $out['wp_posts_orderby']  = in_array($orderby, ['date', 'modified', 'title', 'rand'], true) ? $orderby : 'date';
    $out['wp_posts_order']    = (isset($in['wp_posts_order']) && strtoupper((string) $in['wp_posts_order']) === 'ASC') ? 'ASC' : 'DESC';
    $out['wp_posts_category'] = isset($in['wp_posts_category']) ? sanitize_text_field((string) $in['wp_posts_category']) : '';
    $out['button_label']      = isset($in['button_label']) ? mb_substr(sanitize_text_field((string) $in['button_label']), 0, 40) : '';

    return $out;
}

/**
 * Normalise stored settings (any plugin version) into the current schema.
 */
function slidecrafterreborn_normalize_settings($stored) {
    if (!is_array($stored) || empty($stored)) {
        return slidecrafterreborn_clean_settings([], slidecrafterreborn_default_settings());
    }
    return slidecrafterreborn_clean_settings($stored, slidecrafterreborn_legacy_settings());
}

/**
 * Load a slide (cards + normalised settings) from its post ID.
 */
function slidecrafterreborn_get_slide($post_id) {
    $data     = get_post_meta($post_id, '_slidecrafterreborn_data', true);
    $data     = is_array($data) ? $data : [];
    $cards    = isset($data['cards']) && is_array($data['cards']) ? array_values($data['cards']) : [];
    $settings = slidecrafterreborn_normalize_settings(isset($data['settings']) ? $data['settings'] : []);
    return [
        'id'       => (int) $post_id,
        'title'    => get_the_title($post_id),
        'cards'    => array_slice(array_map('strval', $cards), 0, slidecrafterreborn_max_cards()),
        'settings' => $settings,
        'is_new'   => empty($data),
    ];
}

/**
 * Effective slides-per-view for [desktop, tablet, mobile], honouring the effect.
 */
function slidecrafterreborn_effective_spv($settings, $card_count = null) {
    $effects = slidecrafterreborn_effects();
    $multi   = !empty($effects[$settings['animation_type']]['multi']);
    $spv     = $multi
        ? [$settings['slides_per_view'], $settings['slides_per_view_tablet'], $settings['slides_per_view_mobile']]
        : [1, 1, 1];
    if ($card_count !== null && $card_count > 0) {
        $spv = array_map(function ($n) use ($card_count) {
            return max(1, min($n, $card_count));
        }, $spv);
    }
    return $spv;
}

/* -------------------------------------------------------------------------
 * Card HTML
 * ---------------------------------------------------------------------- */

/**
 * Extra inline-CSS properties WordPress strips by default but that cards need
 * (flex layouts, transforms, shadows…). Only active while we sanitise cards.
 */
function slidecrafterreborn_extra_safe_css($props) {
    return array_merge((array) $props, [
        'display', 'transform', 'transform-origin', 'transition', 'text-shadow', 'filter',
        'backdrop-filter', 'font-family', 'font-style', 'inset', 'cursor', 'mix-blend-mode',
        'place-items', 'place-content', 'justify-items', 'align-self', 'justify-self', 'order',
        'grid-template-columns', 'grid-template-rows', 'grid-column', 'grid-row', 'grid-gap',
        'row-gap', 'column-gap', 'aspect-ratio', 'object-fit', 'object-position', 'gap',
        'box-shadow', 'opacity', 'text-overflow', 'white-space', 'word-break', 'overflow-wrap',
        'flex', 'flex-basis', 'flex-direction', 'flex-flow', 'flex-grow', 'flex-shrink', 'flex-wrap',
        'justify-content', 'align-items', 'align-content', 'letter-spacing', 'text-transform',
        'text-decoration', 'min-height', 'min-width', 'max-width', 'max-height', 'z-index', 'overflow',
    ]);
}

function slidecrafterreborn_card_allowed_html() {
    $allowed = wp_kses_allowed_html('post');
    $common  = [
        'style' => true, 'class' => true, 'id' => true, 'title' => true, 'role' => true,
        'lang' => true, 'dir' => true, 'aria-label' => true, 'aria-hidden' => true,
        'aria-labelledby' => true, 'aria-describedby' => true, 'data-*' => true,
    ];
    $tags = [
        'div', 'span', 'p', 'a', 'img', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'em', 'strong', 'b', 'i', 'u',
        'small', 'br', 'hr', 'ul', 'ol', 'li', 'blockquote', 'cite', 'figure', 'figcaption', 'section',
        'article', 'header', 'footer', 'aside', 'nav', 'time', 'del', 'ins', 'mark', 'sup', 'sub', 'picture', 'source',
    ];
    foreach ($tags as $tag) {
        $allowed[$tag] = array_merge(isset($allowed[$tag]) && is_array($allowed[$tag]) ? $allowed[$tag] : [], $common);
    }
    $allowed['a']   = array_merge($allowed['a'], ['href' => true, 'target' => true, 'rel' => true, 'download' => true, 'hreflang' => true]);
    $allowed['img'] = array_merge($allowed['img'], [
        'src' => true, 'alt' => true, 'width' => true, 'height' => true, 'srcset' => true,
        'sizes' => true, 'loading' => true, 'decoding' => true, 'fetchpriority' => true,
    ]);
    $allowed['source'] = array_merge($allowed['source'], ['srcset' => true, 'media' => true, 'type' => true, 'sizes' => true]);
    $allowed['time']   = array_merge($allowed['time'], ['datetime' => true]);
    return apply_filters('slidecrafterreborn_card_allowed_html', $allowed);
}

/**
 * Sanitise one card's HTML.
 */
function slidecrafterreborn_sanitize_card_html($html) {
    $html = (string) $html;
    if ($html === '') {
        return '';
    }
    add_filter('safe_style_css', 'slidecrafterreborn_extra_safe_css');
    $clean = wp_kses($html, slidecrafterreborn_card_allowed_html());
    remove_filter('safe_style_css', 'slidecrafterreborn_extra_safe_css');
    return $clean;
}

/**
 * Add loading="lazy" (or eager for the first visible slides) to <img> tags that lack it.
 */
function slidecrafterreborn_add_img_loading($html, $loading = 'lazy') {
    if (!is_string($html) || $html === '') {
        return $html;
    }
    $loading = ($loading === 'eager') ? 'eager' : 'lazy';
    return preg_replace_callback(
        '/<img\b([^>]*?)(\/?)>/i',
        function ($matches) use ($loading) {
            if (preg_match('/\bloading\s*=/i', $matches[1])) {
                return $matches[0];
            }
            return '<img loading="' . $loading . '" decoding="async"' . $matches[1] . $matches[2] . '>';
        },
        $html
    );
}

/* -------------------------------------------------------------------------
 * Restricted custom CSS
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_allowed_css_properties() {
    return apply_filters('slidecrafterreborn_allowed_css_properties', [
        'color', 'background', 'background-color', 'font-size', 'font-weight', 'font-style', 'font-family',
        'text-align', 'text-transform', 'text-decoration', 'letter-spacing', 'line-height',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left', 'border-color', 'border-width', 'border-style', 'border-radius',
        'box-shadow', 'opacity', 'width', 'height', 'min-width', 'max-width', 'min-height', 'max-height',
        'display', 'position', 'top', 'right', 'bottom', 'left', 'z-index', 'overflow',
        'flex', 'flex-direction', 'flex-wrap', 'align-items', 'justify-content', 'gap', 'object-fit', 'aspect-ratio',
    ]);
}

/**
 * Turn the restricted custom CSS into safe, scoped CSS.
 *
 * Every rule is scoped to "#scope .swiper-slide". Writing `.title { … }` styles
 * `.title` inside the cards, `& { … }` (or bare declarations) style the slide
 * itself. Only whitelisted properties survive and values may not contain
 * url(), expressions, imports or escape sequences.
 */
function slidecrafterreborn_sanitize_css($css, $scope = '') {
    $allowed = slidecrafterreborn_allowed_css_properties();
    $css     = wp_strip_all_tags((string) $css);
    $css     = preg_replace('#/\*.*?\*/#s', '', $css);
    $prefix  = $scope !== '' ? '#' . $scope . ' .swiper-slide' : '.swiper-slide';

    // Bare declarations (no braces) apply to the slide itself.
    if (strpos($css, '{') === false && trim($css) !== '') {
        $css = '& { ' . $css . ' }';
    }

    $out = '';
    foreach (explode('}', $css) as $rule) {
        $parts = explode('{', $rule);
        if (count($parts) !== 2) {
            continue;
        }
        $selectors = [];
        foreach (explode(',', $parts[0]) as $sel) {
            $sel = trim(preg_replace('/[^a-zA-Z0-9\-_\s\.\#,>+~:*&()]/', '', $sel));
            if ($sel === '' || $sel === '&' || $sel === '.swiper-slide') {
                $selectors[] = $prefix;
            } else {
                $sel = ltrim(str_replace('&', '', $sel));
                $selectors[] = $prefix . ' ' . $sel;
            }
        }
        $decls = '';
        foreach (explode(';', $parts[1]) as $decl) {
            $pos = strpos($decl, ':');
            if ($pos === false) {
                continue;
            }
            $name  = strtolower(trim(substr($decl, 0, $pos)));
            $value = trim(substr($decl, $pos + 1));
            if (!in_array($name, $allowed, true) || $value === '') {
                continue;
            }
            if (preg_match('/url\s*\(|expression|@import|javascript:|behavior|binding|\\\\/i', $value)) {
                continue;
            }
            // A slider rule must not be able to cover the page (fixed overlay).
            if ($name === 'position' && preg_match('/fixed|sticky/i', $value)) {
                continue;
            }
            $value = trim(str_replace(['{', '}', '<', '>', '"', "'", ';'], '', $value));
            if ($value !== '') {
                $decls .= $name . ':' . $value . ';';
            }
        }
        if ($decls !== '' && $selectors) {
            $out .= implode(',', $selectors) . '{' . $decls . '}';
        }
    }
    return $out;
}

/**
 * Re-indent stored custom CSS for the editor textarea.
 */
function slidecrafterreborn_prettify_css_for_display($css) {
    $css = trim((string) $css);
    if ($css === '') {
        return '';
    }
    $css = preg_replace('/\s*{\s*/', " {\n    ", $css);
    $css = preg_replace('/;\s*(?!\s*})/', ";\n    ", $css);
    $css = preg_replace('/\s*}\s*/', "\n}\n\n", $css);
    $css = preg_replace('/\n    \n/', "\n", $css);
    $css = preg_replace('/\n{3,}/', "\n\n", $css);
    return trim($css);
}
