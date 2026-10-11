/**
 * Slide Crafter Reborn — slide editor.
 */
(function ($) {
    'use strict';

    var C = window.slidecrafterrebornAdmin || {};
    var T = C.i18n || {};
    var state = { dirty: false, saving: false, xhr: null, timer: null };
    var SINGLE = { fade: 1, cube: 1, flip: 1, cards: 1 };

    /* ------------------------------------------------------------------ */
    /* helpers                                                             */
    /* ------------------------------------------------------------------ */

    function $cards() { return $('#scr-cards'); }
    function $fields() { return $cards().children('.scr-card-field'); }

    function stripTags(html) {
        return $('<div>').html(html || '').text().replace(/\s+/g, ' ').trim();
    }

    // Card textareas can be wrapped by CodeMirror: always go through these.
    function getVal($ta) {
        var cm = $ta.data('cm');
        if (cm) { cm.save(); }
        return $ta.val();
    }
    function setVal($ta, value) {
        var cm = $ta.data('cm');
        if (cm) { cm.setValue(value); } else { $ta.val(value); }
        $ta.trigger('input');
    }
    function insertAtCursor($ta, text) {
        var cm = $ta.data('cm');
        if (cm) {
            cm.replaceSelection(text);
            cm.focus();
            return;
        }
        var el = $ta[0];
        var start = el.selectionStart || 0;
        var end = el.selectionEnd || 0;
        el.value = el.value.slice(0, start) + text + el.value.slice(end);
        el.selectionStart = el.selectionEnd = start + text.length;
        el.focus();
        $ta.trigger('input');
    }
    function enhance($ta, settings) {
        var s = settings || C.codeEditor;
        if (!s || !window.wp || !wp.codeEditor || $ta.data('cm')) { return; }
        var inst = wp.codeEditor.initialize($ta, s);
        if (!inst || !inst.codemirror) { return; }
        var cm = inst.codemirror;
        $ta.data('cm', cm);
        cm.on('change', function () { cm.save(); onChange(); });
    }
    function syncEditors() {
        $('#slidecrafterreborn_content textarea').each(function () {
            var cm = $(this).data('cm');
            if (cm) { cm.save(); }
        });
    }

    function serialize() {
        syncEditors();
        return $('#slidecrafterreborn_content, #slidecrafterreborn_settings')
            .find(':input:not(.scr-ignore)')
            .filter('[name]')
            .serialize();
    }
    function payload(action) {
        return serialize() + '&' + $.param({
            action: action,
            security: C.nonce,
            post_id: C.postId || 0,
            title: $('#title').val() || ''
        });
    }

    /* ------------------------------------------------------------------ */
    /* dirty state + status                                                */
    /* ------------------------------------------------------------------ */

    function setStatus(kind, text) {
        var $s = $('#scr-status');
        $s.attr('data-kind', kind).text(text || '');
        var $bar = $('#scr-savebar');
        if (kind === 'dirty' || kind === 'error') {
            $('#scr-savebar-text').text(text);
            $bar.prop('hidden', false);
        } else {
            $bar.prop('hidden', true);
        }
    }
    function markDirty() {
        if (!state.dirty) {
            state.dirty = true;
            setStatus('dirty', T.unsaved);
        }
    }
    function onChange() {
        markDirty();
        schedulePreview();
    }

    $(window).on('beforeunload', function (e) {
        if (state.dirty) {
            e.preventDefault();
            e.returnValue = T.leave || '';
            return e.returnValue;
        }
    });

    /* ------------------------------------------------------------------ */
    /* live preview (server-rendered with the real front-end renderer)     */
    /* ------------------------------------------------------------------ */

    function schedulePreview() {
        clearTimeout(state.timer);
        state.timer = setTimeout(refreshPreview, 350);
    }

    function refreshPreview() {
        if (state.xhr) { state.xhr.abort(); }
        var $panel = $('.scr-preview-panel');
        var $mount = $('#scr-preview-mount');
        $panel.addClass('is-loading');
        $('.scr-preview-spinner').addClass('is-active');

        state.xhr = $.post(C.ajaxUrl, payload('slidecrafterreborn_preview'))
            .done(function (res) {
                if (!res || !res.success) { return; }
                var old = $mount.find('.scr-slider')[0];
                var keep = 0;
                if (old && old.__scr && old.__scr.swiper) { keep = old.__scr.swiper.realIndex || 0; }
                if (old && window.SlideCrafterReborn) { SlideCrafterReborn.destroy(old); }
                $mount.html(res.data.html);
                var fresh = $mount.find('.scr-slider')[0];
                if (fresh && window.SlideCrafterReborn) {
                    var sw = SlideCrafterReborn.init(fresh);
                    if (sw && keep && sw.slideToLoop) { sw.slideToLoop(keep, 0); }
                }
            })
            .always(function (xhr, status) {
                if (status === 'abort') { return; }
                $panel.removeClass('is-loading');
                $('.scr-preview-spinner').removeClass('is-active');
            });
    }

    // Initialise the server-rendered first paint.
    function bootPreview() {
        var el = $('#scr-preview-mount .scr-slider')[0];
        if (el && window.SlideCrafterReborn) { SlideCrafterReborn.init(el); }
    }

    $(document).on('click', '.scr-device', function () {
        var $b = $(this);
        $('.scr-device').removeClass('is-active').attr('aria-pressed', 'false');
        $b.addClass('is-active').attr('aria-pressed', 'true');
        $('.scr-preview-frame').attr('data-device', $b.data('device'));
    });

    /* ------------------------------------------------------------------ */
    /* cards                                                               */
    /* ------------------------------------------------------------------ */

    function renumber() {
        var $f = $fields();
        $f.each(function (i) {
            var $c = $(this);
            $c.find('.scr-card-field__num').text(i + 1);
            $c.find('.scr-card-textarea').attr('aria-label', (T.card || 'Card') + ' ' + (i + 1) + ' HTML');
            $c.find('.scr-act-up').prop('disabled', i === 0);
            $c.find('.scr-act-down').prop('disabled', i === $f.length - 1);
            updateSummary($c);
        });
        $('#scr-card-count').text('(' + $f.length + ')');
        $('#add-card').prop('disabled', $f.length >= (C.maxCards || 20));
    }

    function updateSummary($c) {
        var text = stripTags(getVal($c.find('.scr-card-textarea')));
        $c.find('.scr-card-field__summary').text(text ? text.slice(0, 70) : (T.emptyCard || ''));
    }

    function initCardField($c) {
        var $ta = $c.find('.scr-card-textarea');
        enhance($ta);
        if (C.woo) { initProductSearch($c.find('.woo-product-search')); }
    }

    function addCard(html) {
        if ($fields().length >= (C.maxCards || 20)) {
            window.alert(T.maxCards);
            return null;
        }
        var tpl = document.getElementById('scr-card-template');
        var $c = $($.trim(tpl.innerHTML));
        $cards().append($c);
        initCardField($c);
        if (html) { setVal($c.find('.scr-card-textarea'), html); }
        renumber();
        return $c;
    }

    $(document).on('click', '#add-card', function () {
        var $c = addCard('');
        if ($c) {
            var $ta = $c.find('.scr-card-textarea');
            var cm = $ta.data('cm');
            if (cm) { cm.focus(); } else { $ta.focus(); }
            onChange();
        }
    });

    $cards().on('click', '.scr-act-remove', function () {
        var $c = $(this).closest('.scr-card-field');
        var hasContent = $.trim(getVal($c.find('.scr-card-textarea'))) !== '';
        if (hasContent && !window.confirm(T.removeCard)) { return; }
        if ($fields().length === 1) {
            setVal($c.find('.scr-card-textarea'), '');
        } else {
            $c.remove();
        }
        renumber();
        onChange();
    });
    $cards().on('click', '.scr-act-up', function () {
        var $c = $(this).closest('.scr-card-field');
        $c.prev('.scr-card-field').before($c);
        renumber(); onChange();
    });
    $cards().on('click', '.scr-act-down', function () {
        var $c = $(this).closest('.scr-card-field');
        $c.next('.scr-card-field').after($c);
        renumber(); onChange();
    });
    $cards().on('click', '.scr-act-duplicate', function () {
        var $c = $(this).closest('.scr-card-field');
        var $copy = addCard(getVal($c.find('.scr-card-textarea')));
        if ($copy) { $c.after($copy); renumber(); onChange(); }
    });
    $cards().on('click', '.scr-act-collapse', function () {
        toggleCollapse($(this).closest('.scr-card-field'));
    });
    $cards().on('click', '.scr-card-field__summary', function () {
        toggleCollapse($(this).closest('.scr-card-field'));
    });

    function toggleCollapse($c, force) {
        var collapse = typeof force === 'boolean' ? force : !$c.hasClass('is-collapsed');
        $c.toggleClass('is-collapsed', collapse);
        $c.find('.scr-act-collapse').attr('aria-expanded', collapse ? 'false' : 'true')
            .find('.dashicons').toggleClass('dashicons-arrow-up', !collapse).toggleClass('dashicons-arrow-down', collapse);
        updateSummary($c);
        if (!collapse) {
            var cm = $c.find('.scr-card-textarea').data('cm');
            if (cm) { setTimeout(function () { cm.refresh(); }, 0); }
        }
    }
    $(document).on('click', '.scr-act-collapse-all', function () { $fields().each(function () { toggleCollapse($(this), true); }); });
    $(document).on('click', '.scr-act-expand-all', function () { $fields().each(function () { toggleCollapse($(this), false); }); });

    $cards().on('input', '.scr-card-textarea', function () { onChange(); });

    if ($.fn.sortable) {
        $cards().sortable({
            items: '> .scr-card-field',
            handle: '.scr-card-field__handle',
            axis: 'y',
            tolerance: 'pointer',
            placeholder: 'scr-card-field scr-card-field--placeholder',
            forcePlaceholderSize: true,
            update: function () { renumber(); onChange(); }
        });
    }

    /* templates */
    $cards().on('change', '.scr-tpl-select', function () {
        var id = $(this).val();
        $(this).val('');
        var tpl = (C.templates || []).filter(function (t) { return t.id === id; })[0];
        if (!tpl) { return; }
        var $ta = $(this).closest('.scr-card-field').find('.scr-card-textarea');
        if ($.trim(getVal($ta)) === '') { setVal($ta, tpl.html); } else { insertAtCursor($ta, '\n' + tpl.html + '\n'); }
        onChange();
    });

    /* media library */
    var mediaFrame;
    $cards().on('click', '.scr-act-media', function () {
        var $ta = $(this).closest('.scr-card-field').find('.scr-card-textarea');
        if (!window.wp || !wp.media) { return; }
        mediaFrame = wp.media({
            title: T.chooseImage,
            button: { text: T.useImage },
            library: { type: 'image' },
            multiple: false
        });
        mediaFrame.on('select', function () {
            var a = mediaFrame.state().get('selection').first().toJSON();
            var size = (a.sizes && (a.sizes.large || a.sizes.full)) || a;
            var url = size.url;
            var html = getVal($ta);
            if (/<img\b[^>]*\bsrc\s*=/i.test(html)) {
                // Replace the first image of the card, keep all its styling.
                html = html.replace(/(<img\b[^>]*?\bsrc\s*=\s*)(["'])[^"']*\2/i, '$1$2' + url + '$2');
                setVal($ta, html);
            } else {
                var tag = '<img src="' + url + '" alt="' + $('<div>').text(a.alt || '').html().replace(/"/g, '&quot;') + '" width="' + (size.width || '') + '" height="' + (size.height || '') + '" style="display:block;max-width:100%;height:auto;">';
                insertAtCursor($ta, tag);
            }
            onChange();
        });
        mediaFrame.open();
    });

    /* WooCommerce product picker */
    function initProductSearch($sel) {
        if (!$sel.length || !$.fn.select2 || $sel.data('select2')) { return; }
        var esc = function (s) { return $('<div>').text(s == null ? '' : String(s)).html(); };
        $sel.select2({
            width: '220px',
            minimumInputLength: 2,
            placeholder: T.searchProduct,
            ajax: {
                url: C.ajaxUrl, dataType: 'json', delay: 250,
                data: function (p) { return { action: 'slidecrafterreborn_search_products', term: p.term, security: C.nonce }; },
                processResults: function (res) {
                    return { results: ((res && res.data) || []).map(function (i) { return { id: i.id, text: i.title, img: i.img, price: i.price }; }) };
                }
            },
            templateResult: function (item) {
                if (!item.id) { return item.text; }
                return $('<div class="scr-product-opt">' + (item.img ? '<img src="' + encodeURI(item.img) + '" alt="">' : '') + '<div><strong>' + esc(item.text) + '</strong><br><small>' + esc(item.price) + '</small></div></div>');
            }
        }).on('select2:select', function (e) {
            var $ta = $(this).closest('.scr-card-field').find('.scr-card-textarea');
            var $self = $(this);
            $.post(C.ajaxUrl, { action: 'slidecrafterreborn_get_product_html', product_id: e.params.data.id, security: C.nonce }, function (res) {
                if (res && res.success) {
                    insertAtCursor($ta, res.data.html);
                    $self.val(null).trigger('change');
                    onChange();
                }
            });
        });
    }

    /* ------------------------------------------------------------------ */
    /* settings                                                            */
    /* ------------------------------------------------------------------ */

    function updateVisibility() {
        var source = $('#source_type').val();
        var dynamic = source !== 'manual';
        $('#scr-cards-section').prop('hidden', dynamic);
        $('#scr-ai-panel').prop('hidden', dynamic);
        $('#scr-dynamic-settings').prop('hidden', !dynamic);
        $('#scr-dynamic-settings .scr-only-posts').toggle(source === 'wp_posts');
        $('#wp-posts-category-field').prop('hidden', $('#wp_post_type').val() !== 'post');

        var single = !!SINGLE[$('#animation_type').val()];
        $('#scr-spv-field select').prop('disabled', single).closest('.scr-spv__item').toggleClass('is-disabled', single);
        $('#scr-spv-note').prop('hidden', !single).text(single ? T.oneAtATime : '');

        $('#scr-autoplay-settings').prop('hidden', !$('#autoplay').is(':checked'));
    }

    $(document).on('input change', '#slidecrafterreborn_settings :input, #slidecrafterreborn_content #slide-custom-css, #title', function () {
        if ($(this).hasClass('scr-ignore')) { return; }
        updateVisibility();
        onChange();
    });

    if ($.fn.wpColorPicker) {
        $('.scr-color').wpColorPicker({
            change: function (e, ui) { $(this).val(ui.color.toString()); setTimeout(onChange, 0); },
            clear: function () { setTimeout(onChange, 0); }
        });
    }

    if (C.codeEditorCss) { enhance($('#slide-custom-css'), C.codeEditorCss); }

    /* ------------------------------------------------------------------ */
    /* save                                                                */
    /* ------------------------------------------------------------------ */

    function save() {
        if (state.saving) { return; }
        var manual = $('#source_type').val() === 'manual';
        var hasCard = false;
        $fields().each(function () { if ($.trim(getVal($(this).find('.scr-card-textarea'))) !== '') { hasCard = true; } });
        if (manual && !hasCard) {
            setStatus('error', T.noCards);
            return;
        }
        state.saving = true;
        $('#save-slide, .scr-savebar__btn').prop('disabled', true);
        setStatus('saving', T.saving);

        $.post(C.ajaxUrl, payload('slidecrafterreborn_save_slide'))
            .done(function (res) {
                if (res && res.success) {
                    C.postId = res.data.id;
                    $('#slide-shortcode').val(res.data.shortcode).data('post-id', res.data.id);
                    if (res.data.title && !$('#title').val()) { $('#title').val(res.data.title); $('#title-prompt-text').addClass('screen-reader-text'); }
                    state.dirty = false;
                    var now = new Date();
                    setStatus('saved', T.saved + ' · ' + now.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }));
                    if (window.wp && wp.a11y) { wp.a11y.speak(T.saved); }
                } else {
                    var msg = res && res.data && res.data.message;
                    setStatus('error', msg || T.saveError);
                }
            })
            .fail(function (xhr) {
                var msg = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
                setStatus('error', msg || T.saveError);
            })
            .always(function () {
                state.saving = false;
                $('#save-slide, .scr-savebar__btn').prop('disabled', false);
            });
    }

    $(document).on('click', '#save-slide, .scr-savebar__btn', function (e) { e.preventDefault(); save(); });
    $('#post').on('submit', function (e) { e.preventDefault(); save(); });
    $(document).on('keydown', function (e) {
        if ((e.ctrlKey || e.metaKey) && String(e.key).toLowerCase() === 's') {
            e.preventDefault();
            save();
        }
    });

    $(document).on('click', '#copy-shortcode', function (e) {
        e.preventDefault();
        var $btn = $(this);
        var text = $('#slide-shortcode').val();
        var ok = function () {
            var html = $btn.html();
            $btn.html('<span class="dashicons dashicons-yes" style="color:#00a32a"></span>');
            setTimeout(function () { $btn.html(html); }, 1600);
        };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(ok);
        } else {
            $('#slide-shortcode').trigger('select');
            document.execCommand('copy');
            ok();
        }
    });

    /* ------------------------------------------------------------------ */
    /* AI                                                                  */
    /* ------------------------------------------------------------------ */

    function initAi() {
        var $btn = $('#scr-ai-generate');
        if (!$btn.length) { return; }
        var $prompt = $('#scr-ai-prompt');
        var $status = $('#scr-ai-status');
        function show(msg, kind, html) {
            $status.prop('hidden', false).attr('class', 'scr-ai__status is-' + kind);
            if (html) { $status.html(msg); } else { $status.text(msg); }
        }
        $btn.on('click', function () {
            var prompt = $.trim($prompt.val());
            if (!prompt) { $prompt.trigger('focus'); show(T.aiPromptFirst, 'error'); return; }
            var hasContent = false;
            $fields().each(function () { if ($.trim(getVal($(this).find('.scr-card-textarea'))) !== '') { hasContent = true; } });
            if (hasContent && !window.confirm(T.aiReplace)) { return; }

            $btn.prop('disabled', true).text(T.aiGenerating);
            show(T.aiWorking, 'loading');
            $.post(C.ajaxUrl, {
                action: 'slidecrafterreborn_generate_cards_ai',
                security: C.nonce,
                prompt: prompt,
                card_count: parseInt($('#scr-ai-count').val(), 10) || 4
            }).done(function (res) {
                if (!res || !res.success) {
                    var d = (res && res.data) || {};
                    show(d.code === 'no_connector' ? T.aiNoConnector : (d.message || T.aiError), 'error');
                    return;
                }
                var cards = res.data.cards || [];
                if (!cards.length) { show(T.aiEmpty, 'error'); return; }
                $fields().remove();
                cards.forEach(function (html) { addCard(html); });
                renumber();
                onChange();
                show(T.aiDone.replace('%d', cards.length), 'success');
            }).fail(function () {
                show(T.aiServerError, 'error');
            }).always(function () {
                $btn.prop('disabled', false).text(T.aiGenerate);
            });
        });
        $prompt.on('input', function () { $status.prop('hidden', true); });
        $prompt.on('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); $btn.trigger('click'); } });
    }

    /* ------------------------------------------------------------------ */
    /* boot                                                                */
    /* ------------------------------------------------------------------ */

    $(function () {
        $fields().each(function () { initCardField($(this)); });
        renumber();
        updateVisibility();
        bootPreview();
        initAi();
        setStatus('saved', '');
        $('#scr-status').text('');
    });
}(jQuery));
