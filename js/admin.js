(function($) {
    function slidecrafterreborn_log(message, level = 'log') {
        if (window.location.search.includes('debug=1')) {
            console[level](`Slide Crafter Reborn: ${message}`);
        }
    }
    function initSelect2($element) {
        $element.select2({
            ajax: {
                url: ajaxurl,
                dataType: 'json',
                delay: 250,
                data: function (params) {
                    return {
                        action: 'slidecrafterreborn_search_products',
                        term: params.term,
                        security: slidecrafterreborn_ajax.save_nonce
                    };
                },
                processResults: function (data) {
                    return { results: data.data.map(i => ({ id: i.id, text: i.title, img: i.img, price: i.price })) };
                }
            },
            templateResult: function(item) {
                if (!item.id) return item.text;
                return $('<div style="display:flex;align-items:center;gap:8px;"><img src="'+item.img+'" style="width:30px;height:30px;object-fit:cover;border-radius:3px;"><div><div style="font-weight:600;font-size:12px;">'+item.text+'</div><div style="font-size:10px;color:#666;">'+item.price+'</div></div></div>');
            },
            minimumInputLength: 2,
            placeholder: slidecrafterreborn_ajax.search_placeholder
        }).on('select2:select', function (e) {
            // AUTO-INSERTION ICI
            var productId = e.params.data.id;
            var $cardField = $(this).closest('.card-field');
            var $textarea = $cardField.find('textarea[name="cards[]"]');

            $.post(ajaxurl, {
                action: 'slidecrafterreborn_get_product_html',
                product_id: productId,
                security: slidecrafterreborn_ajax.save_nonce
            }, function(response) {
                if (response.success) {
                    var currentVal = $textarea.val();
                    $textarea.val(currentVal + response.data.html).trigger('input');
                    // Reset le select après insertion
                    $element.val(null).trigger('change');
                }
            });
        });
    }
function slcrNotice(message, type = 'warning') {
    const $container = $('#notification-container');
    const $notice = $('<div class="notice notice-' + type + ' is-dismissible" style="margin-top:10px;"><p>' + message + '</p></div>');
    $container.html($notice);
    setTimeout(() => { $notice.fadeOut(() => $notice.remove()); }, 4000);
}

    $(document).ready(function() {
        function saveSlide() {
            var $form = $('#slidecrafterreborn-form');
            var $notification = $('#notification-container');
            var data = {
                action: 'slidecrafterreborn_save_slide',
                security: slidecrafterreborn_ajax.save_nonce || '',
                post_id: $('#slide-shortcode').data('post-id') || 0,
                title: $('#title').val() || '',
                source_type: $('#source_type').val(),
                cards: [],
                custom_css: $('#slide-custom-css').val() || '',
                transition_speed: $('#transition_speed').val() || '3000',
                animation_type: $('#animation_type').val() || 'slide',
                slides_per_view: $('#slides_per_view').val() || '2',
                space_between: $('#space_between').val() || '20',
                loop: $('#loop').is(':checked'),
                pagination: $('#pagination').is(':checked'),
                navigation: $('#navigation').is(':checked'),
                autoplay: $('#autoplay').is(':checked'),
                wp_post_type: $('#wp_post_type').val() || 'post',
                wp_posts_count: $('#wp_posts_count').val() || '5',
                wp_posts_orderby: $('#wp_posts_orderby').val() || 'date',
                wp_posts_order: $('#wp_posts_order').val() || 'DESC',
                wp_posts_category: $('#wp_posts_category').val() || ''
            };
            var $cardTextareas = $('#slidecrafterreborn-cards textarea[name="cards[]"]');
            slidecrafterreborn_log('Found ' + $cardTextareas.length + ' card textareas in #slidecrafterreborn-cards');
            $cardTextareas.each(function(index) {
                var cardContent = $(this).val();
                if (cardContent) {
                    data.cards.push(cardContent);
                    slidecrafterreborn_log('Card ' + index + ' content: ' + cardContent.substring(0, 50) + (cardContent.length > 50 ? '...' : ''));
                }
            });
            slidecrafterreborn_log('Saving slide, title: ' + data.title + ', cards count: ' + data.cards.length + ', settings: ' + JSON.stringify({
                slidesPerView: data.slides_per_view,
                spaceBetween: data.space_between,
                loop: data.loop,
                pagination: data.pagination,
                navigation: data.navigation,
                autoplay: data.autoplay,
                transitionSpeed: data.transition_speed,
                animationType: data.animation_type,
                custom_css: data.custom_css.substring(0, 50) + (data.custom_css.length > 50 ? '...' : '')
            }));
            if (data.source_type === 'manual' && !data.cards.length) {
                $notification.html('<div class="notice notice-error is-dismissible"><p>' + (slidecrafterreborn_ajax.no_cards || 'At least one card is required.') + '</p></div>');
                slidecrafterreborn_log('Save aborted - No cards provided for manual mode', 'error');
                return;
            }
            $notification.html('<div class="notice notice-info is-dismissible"><p>' + (slidecrafterreborn_ajax.saving || 'Saving slide...') + '</p></div>');
            $.ajax({
                url: slidecrafterreborn_ajax.ajax_url,
                type: 'POST',
                data: data,
                success: function(response) {
                    if (response.success) {
                        $('#slide-shortcode').val('[slidecrafterreborn_slide id="' + response.data.id + '"]').data('post-id', response.data.id);
                        $notification.html('<div class="notice notice-success is-dismissible"><p>' + (response.data.is_update ? (slidecrafterreborn_ajax.updated || 'Slide updated successfully!') : (slidecrafterreborn_ajax.created || 'Slide created successfully!')) + '</p></div>');
                        $(window).off('beforeunload');
                        slidecrafterreborn_log('Save successful, slide ID: ' + response.data.id);
                    } else {
                        $notification.html('<div class="notice notice-error is-dismissible"><p>' + (response.data.message || 'Unknown error occurred.') + '</p></div>');
                        slidecrafterreborn_log('Save failed: ' + (response.data.message || 'No message provided'), 'error');
                    }
                },
                error: function(xhr, status, error) {
                    var errorMessage = xhr.responseText || 'No response from server. Check server logs for details.';
                    $notification.html('<div class="notice notice-error is-dismissible"><p>' + (slidecrafterreborn_ajax.error || 'Error saving slide.') + '</p></div>');
                    slidecrafterreborn_log('AJAX error: ' + error + ', status: ' + status + ', response: ' + errorMessage, 'error');
                }
            });
        }
        function initSaveHandler() {
            $('#save-slide').off('click').on('click', function(event) {
                event.preventDefault();
                slidecrafterreborn_log('Save button clicked');
                saveSlide();
            });
        }
        function initCardHandlers() {
    var $cardsContainer = $('#slidecrafterreborn-cards');

    // Délégation d'événement pour la suppression (plus robuste)
    $cardsContainer.off('click', '.remove-card').on('click', '.remove-card', function(e) {
        e.preventDefault();
        const $card = $(this).closest('.card-field');
        const index = $card.index();

        $card.remove();

        // Mise à jour visuelle des labels "Card X"
        $cardsContainer.find('.card-field').each(function(i) {
            $(this).find('label').first().text('Card ' + (i + 1));
        });

        // Mise à jour de la preview
        $('.slidecrafterreborn-slider-preview .swiper-wrapper .swiper-slide').eq(index).remove();
        restartPreviewSwiper();
    });

    // Ajout d'une carte
    $('#add-card').off('click').on('click', function(e) {
        e.preventDefault();
        var currentCount = $cardsContainer.find('.card-field').length;
        if (currentCount >= 10) {
            slcrNotice(slidecrafterreborn_ajax.max_cards, 'error');
            return;
        }

        var newIndex = currentCount;
        // Template propre : PAS de bouton "Insérer", Select2 s'occupe de l'auto-insertion
        var html = `
            <div class="card-field" style="margin-bottom:20px;padding:10px;border:1px solid #ddd;border-radius:4px;background:#fafafa;">
                <label style="display:block;color:#333;font-weight:600;margin-bottom:5px;">Card ${newIndex + 1}</label>
                <textarea name="cards[]" style="width:100%;height:200px;border:1px solid #ccc;border-radius:4px;padding:10px;font-family:monospace;font-size:14px;resize:vertical;"></textarea>
                <div style="margin-top:10px; display:flex; gap:10px; align-items:center;">
                    <select class="woo-product-search" style="width:300px;"></select>
                    <button type="button" class="button remove-card" style="background:#dc3545;color:#fff;border:none;padding:8px 12px;border-radius:4px;margin-left:auto;">${slidecrafterreborn_ajax.remove_label}</button>
                </div>
            </div>`;

        $cardsContainer.append(html);

        // Initialisation du Select2 sur la nouvelle carte
        var $newSelect = $cardsContainer.find('.card-field').last().find('.woo-product-search');
        initSelect2($newSelect);

        // Update Preview
        $('.slidecrafterreborn-slider-preview .swiper-wrapper').append('<div class="swiper-slide" style="display:flex;justify-content:center;background:#eee;padding:10px;border-radius:4px;"></div>');
        restartPreviewSwiper();
    });
}
        var initialPreviewHTML = $('.slidecrafterreborn-slider-preview .swiper-wrapper').html();

        function cleanupSwiperMess() {
            const $wrapper = $('.slidecrafterreborn-slider-preview .swiper-wrapper');
            const $slides = $wrapper.find('.swiper-slide');

            // 1. Supprimer les éléments fantômes injectés par les effets (Cube, Flip, etc.)
            $wrapper.find('.swiper-slide-shadow-cube, .swiper-cube-shadow, .swiper-slide-shadow-left, .swiper-slide-shadow-right').remove();

            // 2. Nettoyer les slides de TOUS les styles inline injectés (transform, opacity, width, z-index)
            // On réapplique uniquement le style minimal nécessaire à l'admin
            $slides.removeAttr('style').attr('style', 'display:flex;justify-content:center;background:#eee;padding:10px;border-radius:4px;');

            // 3. Retirer les classes de statut que Swiper oublie parfois de purger
            $slides.removeClass(function (index, className) {
                return (className.match(/(^|\s)swiper-slide-\S+/g) || []).join(' ');
            });

            slidecrafterreborn_log('Swiper mess cleaned up');
        }

        function restartPreviewSwiper() {
            // Détruire l'instance existante
            if (window.slideCrafterPreviewSwiper && typeof window.slideCrafterPreviewSwiper.destroy === 'function') {
                window.slideCrafterPreviewSwiper.destroy(true, true);
            }

            // Appeler le nettoyeur avant de reconstruire
            cleanupSwiperMess();

            const animationType = $('#animation_type').val() || 'slide';

            const config = {
                effect: animationType,
                loop: $('#loop').is(':checked'),
                autoplay: $('#autoplay').is(':checked') ? { delay: parseInt($('#transition_speed').val()) || 3000 } : false,
                pagination: { el: '.swiper-pagination', clickable: true },
                navigation: { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' },
            };

            // Ajustements selon l'effet
            if (animationType === 'slide') {
                config.slidesPerView = parseInt($('#slides_per_view').val()) || 2;
                config.spaceBetween = parseInt($('#space_between').val()) || 20;
            } else {
                config.slidesPerView = 1;
                config.spaceBetween = 0;
            }

            // Relancer Swiper sur un DOM tout propre
            window.slideCrafterPreviewSwiper = new Swiper('.slidecrafterreborn-slider-preview', config);
        }

        function fetchDynamicPreview(source) {
            var $wrapper = $('.slidecrafterreborn-slider-preview .swiper-wrapper');
            var postData = {
                action: 'get_slide_preview_content',
                source: source,
                security_preview: slidecrafterreborn_ajax.preview_nonce
            };
            if (source === 'wp_posts') {
                postData.wp_post_type     = $('#wp_post_type').val() || 'post';
                postData.wp_posts_count   = $('#wp_posts_count').val() || '5';
                postData.wp_posts_orderby = $('#wp_posts_orderby').val() || 'date';
                postData.wp_posts_order   = $('#wp_posts_order').val() || 'DESC';
                postData.wp_posts_category = $('#wp_posts_category').val() || '';
            }
            $.post(ajaxurl, postData, function(response) {
                $wrapper.html(response);
                restartPreviewSwiper();
                slidecrafterreborn_log(source + ' preview rebuilt');
            });
        }

        function toggleSourceFields() {
            var source = $('#source_type').val();
            var $wrapper = $('.slidecrafterreborn-slider-preview .swiper-wrapper');
            var $cardsSection = $('#slidecrafterreborn-cards');
            var $addButton = $('#add-card').parent();
            var $wpPostsSettings = $('#wp-posts-source-settings');

            if (source === 'woo_featured' || source === 'wp_posts') {
                $cardsSection.hide();
                $addButton.hide();
                $wpPostsSettings.toggle(source === 'wp_posts');
                fetchDynamicPreview(source);
            } else {
                $cardsSection.show();
                $addButton.show();
                $wpPostsSettings.hide();

                var manualHTML = '';
                $('#slidecrafterreborn-cards textarea[name="cards[]"]').each(function() {
                    var content = $(this).val();
                    if (content) {
                        manualHTML += '<div class="swiper-slide" style="display:flex;justify-content:center;background:#eee;padding:10px;border-radius:4px;">' + content + '</div>';
                    }
                });

                if (manualHTML) {
                    $wrapper.html(manualHTML);
                } else if (initialPreviewHTML) {
                    $wrapper.html(initialPreviewHTML);
                }

                setTimeout(function() {
                    restartPreviewSwiper();
                }, 50);

                slidecrafterreborn_log('Manual preview restored and Swiper rebuilt');
            }
        }
        initSaveHandler();
        initCardHandlers();
        initAiGenerator();
        $('.woo-product-search').each(function() {
            initSelect2($(this));
        });
        $(document).on('change', '#source_type', toggleSourceFields);

        toggleSourceFields();

        $(document).on('click', '.notice-dismiss', function() {
            $(this).closest('.notice').remove();
        });

        $(document).on('change', '#animation_type, #slides_per_view, #space_between, #loop, #autoplay, #transition_speed', function() {
            const source = $('#source_type').val();
            slidecrafterreborn_log('Setting changed, updating preview for source: ' + source);
            if (source === 'woo_featured' || source === 'wp_posts') {
                toggleSourceFields();
            } else {
                restartPreviewSwiper();
            }
        });

        // Mise à jour du preview quand les réglages posts changent
        $(document).on('change input', '#wp_post_type, #wp_posts_count, #wp_posts_orderby, #wp_posts_order, #wp_posts_category', function() {
            if ($('#source_type').val() === 'wp_posts') {
                clearTimeout(window.slcrPostsDebounce);
                window.slcrPostsDebounce = setTimeout(function() {
                    fetchDynamicPreview('wp_posts');
                }, 400);
            }
        });

        // Visibilité du champ catégorie selon le post type sélectionné
        $(document).on('change', '#wp_post_type', function() {
            $('#wp-posts-category-field').toggle($(this).val() === 'post');
        });
		// Gestionnaire de copie du shortcode
        $(document).on('click', '#copy-shortcode', function(e) {
			e.preventDefault();
			var $input = $('#slide-shortcode');
			var $btn = $(this);
			var textToCopy = $input.val();

			if (!textToCopy) return;

			// Utilisation de la nouvelle API Clipboard
			navigator.clipboard.writeText(textToCopy).then(function() {
				// Feedback visuel (Succès)
				var originalHtml = $btn.html();
				$btn.html('<span class="dashicons dashicons-yes" style="color:#28a745;"></span>');

				setTimeout(function() {
					$btn.html(originalHtml);
				}, 2000);
			}).catch(function(err) {
				// Fallback au cas où l'utilisateur bloque la permission
				console.error('Erreur lors de la copie : ', err);
				$input.select();
				document.execCommand('copy'); 
			});
		});

    });

    // =========================================================
    // AI CARD GENERATION
    // =========================================================
    function initAiGenerator() {
        var $btn     = $('#scr-ai-generate');
        var $prompt  = $('#scr-ai-prompt');
        var $count   = $('#scr-ai-count');
        var $status  = $('#scr-ai-status');

        if (!$btn.length) return; // AI plugin not active, panel not rendered

        function showStatus(msg, type) {
            // type: 'loading' | 'success' | 'error'
            var styles = {
                loading: 'background:#1e293b;color:#94a3b8;border:1px solid #334155;',
                success: 'background:#dcfce7;color:#166534;border:1px solid #86efac;',
                error:   'background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;'
            };
            $status.attr('style', 'margin-top:12px;padding:10px 14px;border-radius:6px;font-size:13px;' + (styles[type] || '')).html(msg).show();
        }

        function hideStatus() { $status.hide().html(''); }

        function buildCardFieldHtml(index, html) {
            return `<div class="card-field" style="margin-bottom:20px;padding:10px;border:1px solid #ddd;border-radius:4px;background:#fafafa;">
                <label style="display:block;color:#333;font-weight:600;margin-bottom:5px;">Card ${index + 1}</label>
                <textarea name="cards[]" style="width:100%;height:200px;border:1px solid #ccc;border-radius:4px;padding:10px;font-family:monospace;font-size:14px;resize:vertical;">${html.replace(/</g,'&lt;').replace(/>/g,'&gt;')}</textarea>
                <div style="margin-top:10px; display:flex; gap:10px; align-items:center;">
                    <select class="woo-product-search" style="width:300px;"></select>
                    <button type="button" class="button remove-card" style="background:#dc3545;color:#fff;border:none;padding:8px 12px;border-radius:4px;margin-left:auto;">${slidecrafterreborn_ajax.remove_label}</button>
                </div>
            </div>`;
        }

        $btn.on('click', function () {
            var prompt = $.trim($prompt.val());
            var count  = parseInt($count.val()) || 4;

            if (!prompt) {
                $prompt.css('border-color','#f87171');
                $prompt.focus();
                showStatus('&#128073; Describe what you want in the slider first — be as specific as you like!', 'error');
                setTimeout(function(){ $prompt.css('border-color','#334155'); }, 2000);
                return;
            }

            $btn.prop('disabled', true).html('&#10024; Generating…');
            showStatus('&#129302; The AI is crafting your cards… this usually takes 5–15 seconds.', 'loading');

            $.ajax({
                url: slidecrafterreborn_ajax.ajax_url,
                type: 'POST',
                data: {
                    action:     'slidecrafterreborn_generate_cards_ai',
                    security:   slidecrafterreborn_ajax.save_nonce,
                    prompt:     prompt,
                    card_count: count
                },
                success: function (response) {
                    $btn.prop('disabled', false).html('&#10024; Generate');

                    if (!response.success) {
                        var code = response.data && response.data.code;
                        if (code === 'no_connector') {
                            showStatus(
                                '&#128268; <strong>No AI connector configured.</strong> Go to <a href="' + ajaxurl.replace('admin-ajax.php','admin.php?page=ai') + '" style="color:#991b1b;text-decoration:underline;">Settings → AI → Connectors</a> and add an API key, then come back here.',
                                'error'
                            );
                        } else {
                            showStatus('&#10060; ' + (response.data.message || 'Something went wrong. Try again.'), 'error');
                        }
                        return;
                    }

                    var cards = response.data.cards;
                    if (!cards || !cards.length) {
                        showStatus('&#129300; The AI returned empty cards. Try rephrasing your description.', 'error');
                        return;
                    }

                    // Replace all existing card fields
                    var $container = $('#slidecrafterreborn-cards');
                    $container.empty();

                    $.each(cards, function (i, cardHtml) {
                        var fieldHtml = buildCardFieldHtml(i, cardHtml);
                        $container.append(fieldHtml);
                    });

                    // Re-init Select2 on new cards
                    $container.find('.woo-product-search').each(function () {
                        initSelect2($(this));
                    });

                    // Rebuild preview
                    var $wrapper = $('.slidecrafterreborn-slider-preview .swiper-wrapper');
                    $wrapper.empty();
                    $.each(cards, function (i, cardHtml) {
                        $wrapper.append('<div class="swiper-slide" style="display:flex;justify-content:center;background:#eee;padding:10px;border-radius:4px;">' + cardHtml + '</div>');
                    });
                    restartPreviewSwiper();

                    showStatus('&#9989; ' + cards.length + ' cards generated! Review them below, tweak anything you like, then hit <strong>Save Slide</strong>.', 'success');
                },
                error: function () {
                    $btn.prop('disabled', false).html('&#10024; Generate');
                    showStatus('&#10060; Server error. Check your connection and try again.', 'error');
                }
            });
        });

        // Clear error style on input
        $prompt.on('input', function () {
            hideStatus();
            $(this).css('border-color', '#334155');
        });
    }

})(jQuery);
