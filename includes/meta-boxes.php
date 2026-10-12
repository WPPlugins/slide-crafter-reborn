<?php
/**
 * The slide editor screen (Slides → Add New / Edit).
 */
if (!defined('ABSPATH')) exit;

/* -------------------------------------------------------------------------
 * Assets
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_card_templates() {
    $img = function ($seed) {
        return 'https://picsum.photos/seed/' . $seed . '/640/400';
    };
    return [
        [
            'id'    => 'image-text',
            'label' => __('Image + text + button', 'slide-crafter-reborn'),
            'html'  => '<div style="width:100%;background:#fff;border:1px solid #e5e7eb;border-radius:14px;overflow:hidden;text-align:left;">
  <img src="' . $img('scr-one') . '" alt="" style="display:block;width:100%;aspect-ratio:16/10;object-fit:cover;">
  <div style="padding:18px 20px 22px;">
    <h3 style="margin:0 0 8px;font-size:20px;line-height:1.3;color:#1d2327;">' . esc_html__('Your title', 'slide-crafter-reborn') . '</h3>
    <p style="margin:0 0 16px;color:#50575e;line-height:1.55;">' . esc_html__('A short description that makes people want to read more.', 'slide-crafter-reborn') . '</p>
    <a href="#" style="display:inline-block;padding:9px 18px;border-radius:99px;background:#2271b1;color:#fff;text-decoration:none;font-weight:600;">' . esc_html__('Learn more', 'slide-crafter-reborn') . '</a>
  </div>
</div>',
        ],
        [
            'id'    => 'overlay',
            'label' => __('Image with text overlay', 'slide-crafter-reborn'),
            'html'  => '<div style="position:relative;width:100%;min-height:320px;border-radius:14px;overflow:hidden;color:#fff;text-align:left;">
  <img src="' . $img('scr-two') . '" alt="" style="position:absolute;inset:0;width:100%;height:100%;object-fit:cover;">
  <div style="position:absolute;inset:0;background:linear-gradient(to top,rgba(0,0,0,.78),rgba(0,0,0,.05) 65%);"></div>
  <div style="position:absolute;left:0;right:0;bottom:0;padding:22px;">
    <h3 style="margin:0 0 6px;font-size:22px;line-height:1.25;color:#fff;">' . esc_html__('Your title', 'slide-crafter-reborn') . '</h3>
    <p style="margin:0;opacity:.92;line-height:1.5;">' . esc_html__('One line to tell the story.', 'slide-crafter-reborn') . '</p>
  </div>
</div>',
        ],
        [
            'id'    => 'testimonial',
            'label' => __('Testimonial', 'slide-crafter-reborn'),
            'html'  => '<figure style="margin:0;width:100%;padding:28px;background:#fff;border:1px solid #e5e7eb;border-radius:14px;text-align:left;">
  <blockquote style="margin:0 0 18px;padding:0;border:0;font-size:18px;line-height:1.55;font-style:italic;color:#1d2327;">“' . esc_html__('An excellent service, I recommend it without hesitation.', 'slide-crafter-reborn') . '”</blockquote>
  <figcaption style="font-weight:700;color:#1d2327;">' . esc_html__('Marie Dupont', 'slide-crafter-reborn') . '<span style="display:block;font-weight:400;font-size:14px;color:#646970;">' . esc_html__('Customer', 'slide-crafter-reborn') . '</span></figcaption>
</figure>',
        ],
        [
            'id'    => 'cta',
            'label' => __('Call to action panel', 'slide-crafter-reborn'),
            'html'  => '<div style="width:100%;min-height:240px;padding:32px 28px;border-radius:14px;background:linear-gradient(135deg,#2271b1,#0a4b78);color:#fff;text-align:center;display:flex;flex-direction:column;justify-content:center;align-items:center;gap:12px;">
  <h3 style="margin:0;font-size:24px;line-height:1.25;color:#fff;">' . esc_html__('Big announcement', 'slide-crafter-reborn') . '</h3>
  <p style="margin:0;max-width:30em;opacity:.92;line-height:1.5;">' . esc_html__('Explain the offer in a sentence or two.', 'slide-crafter-reborn') . '</p>
  <a href="#" style="display:inline-block;padding:10px 22px;border-radius:99px;background:#fff;color:#0a4b78;text-decoration:none;font-weight:700;">' . esc_html__('Get started', 'slide-crafter-reborn') . '</a>
</div>',
        ],
        [
            'id'    => 'text',
            'label' => __('Simple text', 'slide-crafter-reborn'),
            'html'  => '<div style="width:100%;padding:24px;background:#f6f7f7;border-radius:14px;text-align:left;">
  <h3 style="margin:0 0 8px;font-size:20px;color:#1d2327;">' . esc_html__('Your title', 'slide-crafter-reborn') . '</h3>
  <p style="margin:0;color:#50575e;line-height:1.6;">' . esc_html__('Write your content here. HTML is welcome.', 'slide-crafter-reborn') . '</p>
</div>',
        ],
    ];
}

function slidecrafterreborn_enqueue_admin_assets($hook) {
    $screen = function_exists('get_current_screen') ? get_current_screen() : null;
    if (!$screen || $screen->post_type !== 'slcr_reborn_slide') {
        return;
    }
    $url = SLIDECRAFTERREBORN_URL;

    if ($hook === 'edit.php') {
        wp_enqueue_style('slidecrafterreborn-admin', $url . 'css/admin.css', [], SLIDECRAFTERREBORN_VERSION);
        wp_enqueue_script('slidecrafterreborn-admin-list', $url . 'js/admin-list.js', [], SLIDECRAFTERREBORN_VERSION, true);
        return;
    }
    if (!in_array($hook, ['post.php', 'post-new.php'], true)) {
        return;
    }

    global $post;
    $post_id = $post ? (int) $post->ID : 0;
    $woo     = class_exists('WooCommerce');

    $deps = ['jquery', 'jquery-ui-sortable', 'wp-color-picker', 'wp-util', 'slidecrafterreborn-frontend'];
    if ($woo) {
        wp_enqueue_style('slidecrafterreborn-select2', $url . 'css/select2.min.css', [], '4.0.13');
        wp_enqueue_script('slidecrafterreborn-select2', $url . 'js/select2.min.js', ['jquery'], '4.0.13', true);
        $deps[] = 'slidecrafterreborn-select2';
    }

    $code_html = wp_enqueue_code_editor(['type' => 'text/html', 'codemirror' => ['lint' => false, 'gutters' => [], 'lineWrapping' => true, 'indentUnit' => 2, 'tabSize' => 2, 'viewportMargin' => 20]]);
    $code_css  = wp_enqueue_code_editor(['type' => 'text/css', 'codemirror' => ['lint' => false, 'gutters' => [], 'lineWrapping' => true, 'indentUnit' => 2, 'tabSize' => 2]]);
    wp_enqueue_media(['post' => $post_id]);
    wp_enqueue_style('wp-color-picker');
    wp_enqueue_style('slidecrafterreborn-frontend');
    wp_enqueue_style('slidecrafterreborn-admin', $url . 'css/admin.css', ['slidecrafterreborn-frontend'], SLIDECRAFTERREBORN_VERSION);
    wp_enqueue_script('slidecrafterreborn-admin', $url . 'js/admin.js', $deps, SLIDECRAFTERREBORN_VERSION, true);

    wp_localize_script('slidecrafterreborn-admin', 'slidecrafterrebornAdmin', [
        'ajaxUrl'    => admin_url('admin-ajax.php'),
        'nonce'      => wp_create_nonce('slidecrafterreborn_save_slide'),
        'postId'     => $post_id,
        'maxCards'   => slidecrafterreborn_max_cards(),
        'woo'        => $woo,
        'aiUrl'      => admin_url('admin.php?page=ai'),
        'codeEditor' => $code_html,
        'codeEditorCss' => $code_css,
        'templates'  => slidecrafterreborn_card_templates(),
        'allowedCss' => slidecrafterreborn_allowed_css_properties(),
        'i18n'       => [
            'card'          => __('Card', 'slide-crafter-reborn'),
            'maxCards'      => sprintf(
                /* translators: %d: maximum number of cards */
                __('Maximum %d cards allowed.', 'slide-crafter-reborn'),
                slidecrafterreborn_max_cards()
            ),
            'searchProduct' => __('Search for a product…', 'slide-crafter-reborn'),
            'saving'        => __('Saving…', 'slide-crafter-reborn'),
            'saved'         => __('Saved', 'slide-crafter-reborn'),
            'unsaved'       => __('Unsaved changes', 'slide-crafter-reborn'),
            'saveError'     => __('Could not save. Please try again.', 'slide-crafter-reborn'),
            'noCards'       => __('At least one card is required.', 'slide-crafter-reborn'),
            'previewError'  => __('The preview could not be refreshed.', 'slide-crafter-reborn'),
            'copied'        => __('Copied!', 'slide-crafter-reborn'),
            'copy'          => __('Copy', 'slide-crafter-reborn'),
            'emptyCard'     => __('(empty card)', 'slide-crafter-reborn'),
            'chooseImage'   => __('Choose an image', 'slide-crafter-reborn'),
            'useImage'      => __('Use this image', 'slide-crafter-reborn'),
            'oneAtATime'    => __('This effect shows one card at a time.', 'slide-crafter-reborn'),
            'removeCard'    => __('Remove this card?', 'slide-crafter-reborn'),
            'leave'         => __('You have unsaved changes.', 'slide-crafter-reborn'),
            'aiPromptFirst' => __('Describe what you want in the slider first — be as specific as you like.', 'slide-crafter-reborn'),
            'aiWorking'     => __('The AI is crafting your cards… this usually takes 5–15 seconds.', 'slide-crafter-reborn'),
            'aiGenerate'    => __('Generate', 'slide-crafter-reborn'),
            'aiGenerating'  => __('Generating…', 'slide-crafter-reborn'),
            'aiNoConnector' => __('No AI connector configured. Go to Settings → Connectors, add an API key, then come back here.', 'slide-crafter-reborn'),
            'aiEmpty'       => __('The AI returned empty cards. Try rephrasing your description.', 'slide-crafter-reborn'),
            'aiError'       => __('Something went wrong. Try again.', 'slide-crafter-reborn'),
            'aiServerError' => __('Server error. Check your connection and try again.', 'slide-crafter-reborn'),
            /* translators: %d: number of cards generated by the AI */
            'aiDone'        => __('%d cards generated. Review them below, tweak anything you like, then save.', 'slide-crafter-reborn'),
            'aiReplace'     => __('This replaces the cards you already have. Continue?', 'slide-crafter-reborn'),
        ],
    ]);
}
add_action('admin_enqueue_scripts', 'slidecrafterreborn_enqueue_admin_assets');

/* -------------------------------------------------------------------------
 * Meta boxes
 * ---------------------------------------------------------------------- */

function slidecrafterreborn_slide_metaboxes() {
    add_meta_box('slidecrafterreborn_save', esc_html__('Save', 'slide-crafter-reborn'), 'slidecrafterreborn_save_callback', 'slcr_reborn_slide', 'side', 'high');
    add_meta_box('slidecrafterreborn_settings', esc_html__('Slider settings', 'slide-crafter-reborn'), 'slidecrafterreborn_settings_callback', 'slcr_reborn_slide', 'side', 'default');
    add_meta_box('slidecrafterreborn_content', esc_html__('Slider content', 'slide-crafter-reborn'), 'slidecrafterreborn_content_callback', 'slcr_reborn_slide', 'normal', 'high');
}
add_action('add_meta_boxes', 'slidecrafterreborn_slide_metaboxes');

/**
 * Markup of one card editor. Used for the saved cards and (inside a <template>)
 * for the cards the user adds, so both always look the same.
 */
function slidecrafterreborn_render_card_editor($number, $html = '') {
    $woo = class_exists('WooCommerce');
    ?>
    <div class="scr-card-field">
        <div class="scr-card-field__bar">
            <span class="scr-card-field__handle dashicons dashicons-menu" title="<?php esc_attr_e('Drag to reorder', 'slide-crafter-reborn'); ?>" aria-hidden="true"></span>
            <strong class="scr-card-field__title"><?php esc_html_e('Card', 'slide-crafter-reborn'); ?> <span class="scr-card-field__num"><?php echo (int) $number; ?></span></strong>
            <span class="scr-card-field__summary"></span>
            <span class="scr-card-field__actions">
                <button type="button" class="scr-iconbtn scr-act-up" aria-label="<?php esc_attr_e('Move up', 'slide-crafter-reborn'); ?>" title="<?php esc_attr_e('Move up', 'slide-crafter-reborn'); ?>"><span class="dashicons dashicons-arrow-up-alt2"></span></button>
                <button type="button" class="scr-iconbtn scr-act-down" aria-label="<?php esc_attr_e('Move down', 'slide-crafter-reborn'); ?>" title="<?php esc_attr_e('Move down', 'slide-crafter-reborn'); ?>"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
                <button type="button" class="scr-iconbtn scr-act-duplicate" aria-label="<?php esc_attr_e('Duplicate card', 'slide-crafter-reborn'); ?>" title="<?php esc_attr_e('Duplicate card', 'slide-crafter-reborn'); ?>"><span class="dashicons dashicons-admin-page"></span></button>
                <button type="button" class="scr-iconbtn scr-act-collapse" aria-expanded="true" aria-label="<?php esc_attr_e('Collapse card', 'slide-crafter-reborn'); ?>" title="<?php esc_attr_e('Collapse / expand', 'slide-crafter-reborn'); ?>"><span class="dashicons dashicons-arrow-up"></span></button>
                <button type="button" class="scr-iconbtn scr-iconbtn--danger scr-act-remove" aria-label="<?php esc_attr_e('Remove card', 'slide-crafter-reborn'); ?>" title="<?php esc_attr_e('Remove card', 'slide-crafter-reborn'); ?>"><span class="dashicons dashicons-trash"></span></button>
            </span>
        </div>
        <div class="scr-card-field__body">
            <div class="scr-card-field__tools">
                <select class="scr-tpl-select scr-ignore" aria-label="<?php esc_attr_e('Insert a template', 'slide-crafter-reborn'); ?>">
                    <option value=""><?php esc_html_e('Insert a template…', 'slide-crafter-reborn'); ?></option>
                    <?php foreach (slidecrafterreborn_card_templates() as $tpl) : ?>
                        <option value="<?php echo esc_attr($tpl['id']); ?>"><?php echo esc_html($tpl['label']); ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="button" class="button scr-act-media"><span class="dashicons dashicons-format-image"></span> <?php esc_html_e('Image', 'slide-crafter-reborn'); ?></button>
                <?php if ($woo) : ?>
                    <select class="woo-product-search scr-ignore" aria-label="<?php esc_attr_e('Add a WooCommerce product', 'slide-crafter-reborn'); ?>"></select>
                <?php endif; ?>
            </div>
            <textarea name="cards[]" class="scr-card-textarea" rows="9" spellcheck="false" aria-label="<?php esc_attr_e('Card HTML', 'slide-crafter-reborn'); ?>"><?php echo esc_textarea($html); ?></textarea>
        </div>
    </div>
    <?php
}

function slidecrafterreborn_content_callback($post) {
    wp_nonce_field('slidecrafterreborn_save_slide', 'slidecrafterreborn_nonce');

    $slide    = slidecrafterreborn_get_slide($post->ID);
    $settings = $slide['settings'];
    $cards    = array_map('slidecrafterreborn_unescape_html', $slide['cards']);
    if (empty($cards)) {
        $cards = [''];
    }
    $is_manual = $settings['source_type'] === 'manual';
    $max_cards = slidecrafterreborn_max_cards();
    ?>
    <div id="slidecrafterreborn-app" class="scr-app">

        <section class="scr-panel scr-preview-panel" aria-labelledby="scr-preview-title">
            <div class="scr-panel__bar">
                <h3 id="scr-preview-title" class="scr-panel__title"><?php esc_html_e('Live preview', 'slide-crafter-reborn'); ?></h3>
                <span class="spinner scr-preview-spinner"></span>
                <span class="scr-devices" role="group" aria-label="<?php esc_attr_e('Preview size', 'slide-crafter-reborn'); ?>">
                    <button type="button" class="scr-device is-active scr-ignore" data-device="desktop" aria-pressed="true"><span class="dashicons dashicons-desktop"></span><span class="scr-device__label"><?php esc_html_e('Desktop', 'slide-crafter-reborn'); ?></span></button>
                    <button type="button" class="scr-device scr-ignore" data-device="tablet" aria-pressed="false"><span class="dashicons dashicons-tablet"></span><span class="scr-device__label"><?php esc_html_e('Tablet', 'slide-crafter-reborn'); ?></span></button>
                    <button type="button" class="scr-device scr-ignore" data-device="mobile" aria-pressed="false"><span class="dashicons dashicons-smartphone"></span><span class="scr-device__label"><?php esc_html_e('Mobile', 'slide-crafter-reborn'); ?></span></button>
                </span>
            </div>
            <div class="scr-preview-stage">
                <div class="scr-preview-frame" data-device="desktop">
                    <div id="scr-preview-mount"><?php
                        // Same renderer as the front-end: first paint is already exact.
                        $slidecrafterreborn_preview_html = slidecrafterreborn_render_slider([
                            'id'       => $post->ID,
                            'title'    => $post->post_title,
                            'cards'    => $cards,
                            'settings' => $settings,
                        ], ['dom_id' => 'scr-preview', 'preview' => true]);
                        echo $slidecrafterreborn_preview_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- markup built and escaped by slidecrafterreborn_render_slider(); cards go through wp_kses.
                    ?></div>
                </div>
            </div>
        </section>

        <?php slidecrafterreborn_render_ai_panel(); ?>

        <section id="scr-cards-section" class="scr-panel" <?php echo $is_manual ? '' : 'hidden'; ?>>
            <div class="scr-panel__bar">
                <h3 class="scr-panel__title"><?php esc_html_e('Cards', 'slide-crafter-reborn'); ?> <span class="scr-count" id="scr-card-count"></span></h3>
                <span class="scr-panel__tools">
                    <button type="button" class="button-link scr-act-collapse-all"><?php esc_html_e('Collapse all', 'slide-crafter-reborn'); ?></button>
                    <button type="button" class="button-link scr-act-expand-all"><?php esc_html_e('Expand all', 'slide-crafter-reborn'); ?></button>
                </span>
            </div>
            <div id="scr-cards" class="scr-cards" data-max="<?php echo (int) $max_cards; ?>">
                <?php foreach ($cards as $index => $card) {
                    slidecrafterreborn_render_card_editor($index + 1, $card);
                } ?>
            </div>
            <p class="scr-cards-foot">
                <button type="button" id="add-card" class="button button-secondary"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add a card', 'slide-crafter-reborn'); ?></button>
                <span class="description"><?php
                    /* translators: %d: maximum number of cards */
                    printf(esc_html__('Up to %d cards. HTML and inline styles are supported.', 'slide-crafter-reborn'), (int) $max_cards);
                ?></span>
            </p>
            <template id="scr-card-template"><?php slidecrafterreborn_render_card_editor(0, ''); ?></template>
        </section>

        <details class="scr-panel scr-css-panel" <?php echo $settings['custom_css'] !== '' ? 'open' : ''; ?>>
            <summary><?php esc_html_e('Custom CSS (restricted)', 'slide-crafter-reborn'); ?></summary>
            <div class="scr-css-panel__body">
                <textarea id="slide-custom-css" name="slidecrafterreborn_custom_css" rows="10" spellcheck="false" placeholder="<?php echo esc_attr(".title { color: #c2185b; font-size: 22px; }\n& { border-radius: 16px; }"); ?>"><?php echo esc_textarea(slidecrafterreborn_prettify_css_for_display($settings['custom_css'])); ?></textarea>
                <p class="description">
                    <?php esc_html_e('Each rule is applied inside the cards of this slider only. Use & (or declarations without a selector) to style the card wrapper itself.', 'slide-crafter-reborn'); ?>
                </p>
                <p class="description">
                    <strong><?php esc_html_e('Allowed properties:', 'slide-crafter-reborn'); ?></strong>
                    <code><?php echo esc_html(implode(', ', slidecrafterreborn_allowed_css_properties())); ?></code>
                </p>
            </div>
        </details>
    </div>
    <?php
}

function slidecrafterreborn_render_ai_panel() {
    $available = slidecrafterreborn_ai_is_available();
    $is_manual = true;
    ?>
    <details id="scr-ai-panel" class="scr-panel scr-ai <?php echo $available ? 'is-ready' : 'is-setup'; ?>">
        <summary>
            <span class="dashicons dashicons-lightbulb" aria-hidden="true"></span>
            <?php esc_html_e('Generate cards with AI', 'slide-crafter-reborn'); ?>
            <?php if (!$available) : ?><span class="scr-badge"><?php esc_html_e('Setup needed', 'slide-crafter-reborn'); ?></span><?php endif; ?>
        </summary>
        <div class="scr-ai__body">
        <?php if ($available) : ?>
            <p class="description"><?php esc_html_e('Describe your slider in plain language — the AI writes the HTML cards for you.', 'slide-crafter-reborn'); ?></p>
            <div class="scr-ai__row">
                <p class="scr-ai__prompt">
                    <label for="scr-ai-prompt"><?php esc_html_e('What should be in the slider?', 'slide-crafter-reborn'); ?></label>
                    <input type="text" id="scr-ai-prompt" class="scr-ignore large-text" placeholder="<?php esc_attr_e('e.g. 4 cards about our best hiking boots, with image, title and short description', 'slide-crafter-reborn'); ?>" />
                </p>
                <p>
                    <label for="scr-ai-count"><?php esc_html_e('Cards', 'slide-crafter-reborn'); ?></label>
                    <select id="scr-ai-count" class="scr-ignore">
                        <?php for ($i = 1; $i <= min(10, slidecrafterreborn_max_cards()); $i++) : ?>
                            <option value="<?php echo (int) $i; ?>" <?php selected($i, 4); ?>><?php echo (int) $i; ?></option>
                        <?php endfor; ?>
                    </select>
                </p>
                <p><button type="button" id="scr-ai-generate" class="button button-primary"><?php esc_html_e('Generate', 'slide-crafter-reborn'); ?></button></p>
            </div>
            <div id="scr-ai-status" class="scr-ai__status" role="status" hidden></div>
        <?php else : ?>
            <p><?php esc_html_e('Install and activate the WordPress "AI" plugin, then go to Settings → Connectors and add an API key (OpenAI, Anthropic, or Google AI). Once that is done, a Generate button appears here to create all your cards from a single sentence.', 'slide-crafter-reborn'); ?></p>
            <p><a class="button" href="<?php echo esc_url(admin_url('plugin-install.php?s=ai+wordpress&tab=search&type=term')); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e('Find the AI plugin', 'slide-crafter-reborn'); ?></a></p>
        <?php endif; ?>
        </div>
    </details>
    <?php
}

function slidecrafterreborn_save_callback($post) {
    $shortcode = '[slidecrafterreborn_slide id="' . (int) $post->ID . '"]';
    ?>
    <div class="scr-save">
        <p class="scr-save__status" id="scr-status" role="status" aria-live="polite"></p>
        <p class="scr-save__actions">
            <button type="button" id="save-slide" class="button button-primary button-large"><?php esc_html_e('Save slider', 'slide-crafter-reborn'); ?></button>
        </p>
        <p class="scr-save__hint description"><?php
            /* translators: keyboard shortcut hint */
            esc_html_e('Tip: Ctrl/⌘ + S', 'slide-crafter-reborn');
        ?></p>
        <hr>
        <label for="slide-shortcode" class="scr-label"><?php esc_html_e('Shortcode', 'slide-crafter-reborn'); ?></label>
        <div class="scr-copy-row">
            <input type="text" id="slide-shortcode" class="scr-ignore" value="<?php echo esc_attr($shortcode); ?>" data-post-id="<?php echo esc_attr($post->ID); ?>" readonly />
            <button type="button" id="copy-shortcode" class="button" title="<?php esc_attr_e('Copy to clipboard', 'slide-crafter-reborn'); ?>" aria-label="<?php esc_attr_e('Copy to clipboard', 'slide-crafter-reborn'); ?>"><span class="dashicons dashicons-admin-page"></span></button>
        </div>
        <p class="description"><?php esc_html_e('Or add the “Slide Crafter” block in the editor.', 'slide-crafter-reborn'); ?></p>
        <?php if ($post->post_status !== 'auto-draft' && current_user_can('edit_post', $post->ID)) : ?>
            <p class="scr-save__export">
                <a class="button" href="<?php echo esc_url(slidecrafterreborn_portable_export_url($post->ID)); ?>"><span class="dashicons dashicons-download" aria-hidden="true"></span> <?php esc_html_e('Export', 'slide-crafter-reborn'); ?></a>
            </p>
            <p class="description"><?php esc_html_e('Downloads a zip with the settings and the images stored on this site.', 'slide-crafter-reborn'); ?></p>
        <?php endif; ?>
        <?php if (current_user_can('delete_post', $post->ID)) : ?>
            <p class="scr-save__trash"><a class="submitdelete" href="<?php echo esc_url(get_delete_post_link($post->ID)); ?>"><?php esc_html_e('Move to Trash', 'slide-crafter-reborn'); ?></a></p>
        <?php endif; ?>
    </div>
    <div id="scr-savebar" class="scr-savebar" hidden>
        <span class="scr-savebar__msg"><span class="dashicons dashicons-warning" aria-hidden="true"></span> <span id="scr-savebar-text"></span></span>
        <button type="button" class="button button-primary scr-savebar__btn"><?php esc_html_e('Save slider', 'slide-crafter-reborn'); ?></button>
    </div>
    <?php
}

function slidecrafterreborn_settings_callback($post) {
    $slide = slidecrafterreborn_get_slide($post->ID);
    $s     = $slide['settings'];
    $name  = function ($key) {
        return 'slidecrafterreborn_settings[' . $key . ']';
    };
    $switch = function ($key, $label, $checked, $extra = '') use ($name) {
        printf(
            '<label class="scr-switch" %4$s><input type="checkbox" id="%1$s" name="%2$s" value="1" %3$s /><span class="scr-switch__ui" aria-hidden="true"></span><span class="scr-switch__label">%5$s</span></label>',
            esc_attr($key),
            esc_attr($name($key)),
            checked($checked, true, false),
            $extra, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static attribute string
            esc_html($label)
        );
    };
    $public_types = get_post_types(['public' => true], 'objects');
    ?>
    <div class="scr-settings">

        <fieldset class="scr-fieldset">
            <legend><?php esc_html_e('Content', 'slide-crafter-reborn'); ?></legend>
            <p class="scr-field">
                <label for="source_type"><?php esc_html_e('Data source', 'slide-crafter-reborn'); ?></label>
                <select id="source_type" name="<?php echo esc_attr($name('source_type')); ?>">
                    <option value="manual" <?php selected($s['source_type'], 'manual'); ?>><?php esc_html_e('Manual (HTML cards)', 'slide-crafter-reborn'); ?></option>
                    <option value="wp_posts" <?php selected($s['source_type'], 'wp_posts'); ?>><?php esc_html_e('WordPress posts (dynamic)', 'slide-crafter-reborn'); ?></option>
                    <?php if (class_exists('WooCommerce')) : ?>
                        <option value="woo_featured" <?php selected($s['source_type'], 'woo_featured'); ?>><?php esc_html_e('Featured products (WooCommerce)', 'slide-crafter-reborn'); ?></option>
                    <?php endif; ?>
                </select>
            </p>

            <div id="scr-dynamic-settings" <?php echo $s['source_type'] === 'manual' ? 'hidden' : ''; ?>>
                <p class="description"><?php esc_html_e('The slider updates automatically as you publish new content.', 'slide-crafter-reborn'); ?></p>
                <div class="scr-only-posts">
                    <p class="scr-field">
                        <label for="wp_post_type"><?php esc_html_e('Post type', 'slide-crafter-reborn'); ?></label>
                        <select id="wp_post_type" name="<?php echo esc_attr($name('wp_post_type')); ?>">
                            <?php foreach ($public_types as $type) :
                                if (in_array($type->name, ['attachment', 'slcr_reborn_slide'], true)) { continue; } ?>
                                <option value="<?php echo esc_attr($type->name); ?>" <?php selected($s['wp_post_type'], $type->name); ?>><?php echo esc_html($type->label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                    <p class="scr-field">
                        <label for="wp_posts_orderby"><?php esc_html_e('Order by', 'slide-crafter-reborn'); ?></label>
                        <select id="wp_posts_orderby" name="<?php echo esc_attr($name('wp_posts_orderby')); ?>">
                            <option value="date" <?php selected($s['wp_posts_orderby'], 'date'); ?>><?php esc_html_e('Date published', 'slide-crafter-reborn'); ?></option>
                            <option value="modified" <?php selected($s['wp_posts_orderby'], 'modified'); ?>><?php esc_html_e('Date modified', 'slide-crafter-reborn'); ?></option>
                            <option value="title" <?php selected($s['wp_posts_orderby'], 'title'); ?>><?php esc_html_e('Title (A–Z)', 'slide-crafter-reborn'); ?></option>
                            <option value="rand" <?php selected($s['wp_posts_orderby'], 'rand'); ?>><?php esc_html_e('Random', 'slide-crafter-reborn'); ?></option>
                        </select>
                    </p>
                    <p class="scr-field">
                        <label for="wp_posts_order"><?php esc_html_e('Order', 'slide-crafter-reborn'); ?></label>
                        <select id="wp_posts_order" name="<?php echo esc_attr($name('wp_posts_order')); ?>">
                            <option value="DESC" <?php selected($s['wp_posts_order'], 'DESC'); ?>><?php esc_html_e('Newest first', 'slide-crafter-reborn'); ?></option>
                            <option value="ASC" <?php selected($s['wp_posts_order'], 'ASC'); ?>><?php esc_html_e('Oldest first', 'slide-crafter-reborn'); ?></option>
                        </select>
                    </p>
                    <p class="scr-field" id="wp-posts-category-field" <?php echo $s['wp_post_type'] === 'post' ? '' : 'hidden'; ?>>
                        <label for="wp_posts_category"><?php esc_html_e('Category (optional)', 'slide-crafter-reborn'); ?></label>
                        <input type="text" id="wp_posts_category" name="<?php echo esc_attr($name('wp_posts_category')); ?>" value="<?php echo esc_attr($s['wp_posts_category']); ?>" placeholder="<?php esc_attr_e('e.g. news, events', 'slide-crafter-reborn'); ?>" />
                        <span class="description"><?php esc_html_e('Category slug(s), comma separated. Leave blank for all.', 'slide-crafter-reborn'); ?></span>
                    </p>
                    <p class="scr-field scr-field--switch"><?php $switch('wp_posts_exclude_current', __('Hide the page being viewed', 'slide-crafter-reborn'), $s['wp_posts_exclude_current']); ?></p>
                    <p class="scr-field scr-field--switch"><?php $switch('show_excerpt', __('Show the excerpt', 'slide-crafter-reborn'), $s['show_excerpt']); ?></p>
                </div>
                <p class="scr-field">
                    <label for="wp_posts_count"><?php esc_html_e('Number of cards', 'slide-crafter-reborn'); ?></label>
                    <input type="number" id="wp_posts_count" name="<?php echo esc_attr($name('wp_posts_count')); ?>" value="<?php echo esc_attr($s['wp_posts_count']); ?>" min="1" max="20" />
                </p>
                <p class="scr-field">
                    <label for="button_label"><?php esc_html_e('Button label', 'slide-crafter-reborn'); ?></label>
                    <input type="text" id="button_label" name="<?php echo esc_attr($name('button_label')); ?>" value="<?php echo esc_attr($s['button_label']); ?>" placeholder="<?php esc_attr_e('Read more', 'slide-crafter-reborn'); ?>" maxlength="40" />
                </p>
            </div>
        </fieldset>

        <fieldset class="scr-fieldset">
            <legend><?php esc_html_e('Layout', 'slide-crafter-reborn'); ?></legend>
            <p class="scr-field">
                <label for="animation_type"><?php esc_html_e('Effect', 'slide-crafter-reborn'); ?></label>
                <select id="animation_type" name="<?php echo esc_attr($name('animation_type')); ?>">
                    <?php foreach (slidecrafterreborn_effects() as $slug => $effect) : ?>
                        <option value="<?php echo esc_attr($slug); ?>" data-multi="<?php echo $effect['multi'] ? '1' : '0'; ?>" <?php selected($s['animation_type'], $slug); ?>><?php echo esc_html($effect['label']); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <div class="scr-field" id="scr-spv-field">
                <span class="scr-label" id="scr-spv-label"><?php esc_html_e('Cards per view', 'slide-crafter-reborn'); ?></span>
                <div class="scr-spv" role="group" aria-labelledby="scr-spv-label">
                    <?php
                    $spv_fields = [
                        'slides_per_view'        => ['dashicons-desktop',    __('Desktop', 'slide-crafter-reborn')],
                        'slides_per_view_tablet' => ['dashicons-tablet',     __('Tablet', 'slide-crafter-reborn')],
                        'slides_per_view_mobile' => ['dashicons-smartphone', __('Mobile', 'slide-crafter-reborn')],
                    ];
                    foreach ($spv_fields as $key => $meta) : ?>
                        <label class="scr-spv__item" for="<?php echo esc_attr($key); ?>">
                            <span class="dashicons <?php echo esc_attr($meta[0]); ?>" aria-hidden="true"></span>
                            <span class="screen-reader-text"><?php echo esc_html($meta[1]); ?></span>
                            <select id="<?php echo esc_attr($key); ?>" name="<?php echo esc_attr($name($key)); ?>" title="<?php echo esc_attr($meta[1]); ?>">
                                <?php for ($n = 1; $n <= 6; $n++) : ?>
                                    <option value="<?php echo (int) $n; ?>" <?php selected($s[$key], $n); ?>><?php echo (int) $n; ?></option>
                                <?php endfor; ?>
                            </select>
                        </label>
                    <?php endforeach; ?>
                </div>
                <span class="description" id="scr-spv-note" hidden></span>
            </div>
            <p class="scr-field">
                <label for="space_between"><?php esc_html_e('Space between cards (px)', 'slide-crafter-reborn'); ?></label>
                <input type="number" id="space_between" name="<?php echo esc_attr($name('space_between')); ?>" value="<?php echo esc_attr($s['space_between']); ?>" min="0" max="100" />
            </p>
            <p class="scr-field">
                <label for="align"><?php esc_html_e('Card alignment', 'slide-crafter-reborn'); ?></label>
                <select id="align" name="<?php echo esc_attr($name('align')); ?>">
                    <?php foreach (slidecrafterreborn_aligns() as $slug => $label) : ?>
                        <option value="<?php echo esc_attr($slug); ?>" <?php selected($s['align'], $slug); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
        </fieldset>

        <fieldset class="scr-fieldset">
            <legend><?php esc_html_e('Behavior', 'slide-crafter-reborn'); ?></legend>
            <p class="scr-field scr-field--switch"><?php $switch('navigation', __('Navigation arrows', 'slide-crafter-reborn'), $s['navigation']); ?></p>
            <p class="scr-field scr-field--switch"><?php $switch('pagination', __('Pagination dots', 'slide-crafter-reborn'), $s['pagination']); ?></p>
            <p class="scr-field scr-field--switch"><?php $switch('loop', __('Endless loop', 'slide-crafter-reborn'), $s['loop']); ?></p>
            <p class="scr-field scr-field--switch"><?php $switch('autoplay', __('Autoplay', 'slide-crafter-reborn'), $s['autoplay']); ?></p>
            <div id="scr-autoplay-settings" <?php echo $s['autoplay'] ? '' : 'hidden'; ?>>
                <p class="scr-field">
                    <label for="transition_speed"><?php esc_html_e('Delay between slides (ms)', 'slide-crafter-reborn'); ?></label>
                    <input type="number" id="transition_speed" name="<?php echo esc_attr($name('transition_speed')); ?>" value="<?php echo esc_attr($s['transition_speed']); ?>" min="1000" max="60000" step="100" />
                </p>
                <p class="scr-field scr-field--switch"><?php $switch('autoplay_pause_hover', __('Pause on hover', 'slide-crafter-reborn'), $s['autoplay_pause_hover']); ?></p>
                <p class="scr-field scr-field--switch"><?php $switch('autoplay_button', __('Show a pause button', 'slide-crafter-reborn'), $s['autoplay_button']); ?></p>
            </div>
        </fieldset>

        <fieldset class="scr-fieldset">
            <legend><?php esc_html_e('Look', 'slide-crafter-reborn'); ?></legend>
            <p class="scr-field">
                <label for="look"><?php esc_html_e('Style', 'slide-crafter-reborn'); ?></label>
                <select id="look" name="<?php echo esc_attr($name('look')); ?>">
                    <?php foreach (slidecrafterreborn_looks() as $slug => $label) : ?>
                        <option value="<?php echo esc_attr($slug); ?>" <?php selected($s['look'], $slug); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </p>
            <p class="scr-field">
                <label for="accent"><?php esc_html_e('Accent color', 'slide-crafter-reborn'); ?></label>
                <input type="text" id="accent" class="scr-color" name="<?php echo esc_attr($name('accent')); ?>" value="<?php echo esc_attr($s['accent']); ?>" data-default-color="#2271b1" />
            </p>
        </fieldset>
    </div>
    <?php
}
