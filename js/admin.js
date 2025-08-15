(function($) {
    function slidecrafterreborn_log(message, level = 'log') {
        if (window.location.search.includes('debug=1')) {
            console[level](`Slide Crafter Reborn: ${message}`);
        }
    }

    $(document).ready(function() {
        function saveSlide() {
            var $form = $('#slidecrafterreborn-form');
            var $notification = $('#notification-container');
            var data = {
                action: 'slidecrafterreborn_save_slide',
                security: slidecrafterreborn_ajax.save_nonce || '',
                post_id: $('#slide-shortcode').data('post-id') || 0,
                title: $('#slide-title').val() || '',
                cards: [],
                custom_css: $('#slide-custom-css').val() || '',
                transition_speed: $('#transition_speed').val() || '3000',
                animation_type: $('#animation_type').val() || 'slide',
                slides_per_view: $('#slides_per_view').val() || '2',
                space_between: $('#space_between').val() || '20',
                loop: $('#loop').is(':checked'),
                pagination: $('#pagination').is(':checked'),
                navigation: $('#navigation').is(':checked'),
                autoplay: $('#autoplay').is(':checked')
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
            if (!data.cards.length) {
                $notification.html('<div class="notice notice-error is-dismissible"><p>' + (slidecrafterreborn_ajax.no_cards || 'At least one card is required.') + '</p></div>');
                slidecrafterreborn_log('Save aborted - No cards provided', 'error');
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
            var cardCount = $cardsContainer.find('.card-field').length;
            $cardsContainer.off('click', '.remove-card').on('click', '.remove-card', function(e) {
                e.preventDefault();
                $(this).closest('.card-field').remove();
                cardCount = Math.max(1, cardCount - 1);
                slidecrafterreborn_log('Card removed, new cardCount: ' + cardCount);
            });
            $('#add-card').off('click').on('click', function(e) {
                e.preventDefault();
                slidecrafterreborn_log('Add card button clicked, current cardCount: ' + cardCount);
                if (cardCount >= 10) {
                    alert(slidecrafterreborn_ajax.max_cards || 'Maximum 10 cards allowed.');
                    return;
                }
                var newIndex = cardCount;
                cardCount++;
                var html = '<div class="card-field" style="margin-bottom:20px;padding:10px;border:1px solid #ddd;border-radius:4px;background:#fafafa;">' +
                           '<label for="slide-card-' + newIndex + '" style="display:block;color:#333;font-weight:600;margin-bottom:5px;">' + (slidecrafterreborn_ajax.card_label || 'Card %d HTML').replace('%d', newIndex + 1) + '</label>' +
                           '<textarea id="slide-card-' + newIndex + '" name="cards[]" style="width:100%;height:200px;border:1px solid #ccc;border-radius:4px;padding:10px;font-family:monospace;font-size:14px;resize:vertical;" placeholder="Enter HTML for card ' + (newIndex + 1) + ' (e.g., &lt;article class=&quot;card&quot;&gt;...&lt;/article&gt;)"></textarea>' +
                           '<button class="button remove-card" style="margin-top:5px;background:#dc3545;color:#fff;border:none;padding:8px 12px;border-radius:4px;">' + (slidecrafterreborn_ajax.remove_card || 'Remove Card') + '</button>' +
                           '</div>';
                $cardsContainer.append(html);
                slidecrafterreborn_log('Card added, index: ' + newIndex + ', new cardCount: ' + cardCount);
            });
        }
        initSaveHandler();
        initCardHandlers();
        $(document).on('click', '.notice-dismiss', function() {
            $(this).closest('.notice').remove();
        });
    });
})(jQuery);
