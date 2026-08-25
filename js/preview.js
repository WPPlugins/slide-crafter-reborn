(function($) {
    function slidecrafterreborn_log(message, level = 'log') {
        if (window.location.search.includes('debug=1')) {
            console[level](`Slide Crafter Reborn: ${message}`);
        }
    }

    $(document).ready(function() {
        var $previewWrapper = $('.slidecrafterreborn-slider-preview .swiper-wrapper');
        var $previewContainer = $('.slidecrafterreborn-slider-preview');
        var $cssInput = $('#slide-custom-css');
        var $slidesPerViewInput = $('#slides_per_view');
        var $spaceBetweenInput = $('#space_between');
        var $loopInput = $('#loop');
        var $paginationInput = $('#pagination');
        var $navigationInput = $('#navigation');
        var $autoplayInput = $('#autoplay');
        var $transitionSpeedInput = $('#transition_speed');
        var $animationTypeInput = $('#animation_type');
        function updatePreview() {
            var cards = [];
            $('#slidecrafterreborn-cards textarea[name="cards[]"]').each(function() {
                var html = $(this).val();
                if (html) {
                    cards.push(html);
                }
            });
            var css = $cssInput.val();
            var slidesPerView = parseInt($slidesPerViewInput.val()) || 2;
            if (cards.length < slidesPerView) {
                slidesPerView = cards.length || 1;
            }
            var spaceBetween = parseInt($spaceBetweenInput.val()) || 20;
            var loop = $loopInput.is(':checked') && cards.length > 1;
            var pagination = $paginationInput.is(':checked');
            var navigation = $navigationInput.is(':checked');
            var autoplay = $autoplayInput.is(':checked');
            if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                autoplay = false;
            }
            var transitionSpeed = parseInt($transitionSpeedInput.val()) || 3000;
            var animationType = $animationTypeInput.val() || 'slide';
            if (animationType === 'cube') {
                slidesPerView = 1;
            }
            slidecrafterreborn_log('Updating preview, cards count: ' + cards.length + ', settings: ' + JSON.stringify({slidesPerView, spaceBetween, loop, pagination, navigation, autoplay, transitionSpeed, animationType}));
            var allowedProps = ['color', 'background-color', 'font-size', 'font-weight', 'text-align', 'padding', 'margin', 'border', 'border-radius', 'width', 'height', 'display', 'position', 'top', 'right', 'bottom', 'left', 'line-height'];
            var sanitizedCss = '';
            if (css) {
                css = css.replace(/\/\*.*?\*\//g, '');
                var rules = css.split('}');
                rules.forEach(function(rule) {
                    rule = rule.trim();
                    if (!rule) return;
                    var parts = rule.split('{');
                    if (parts.length !== 2) return;
                    var selector = parts[0].trim();
                    selector = selector.replace(/[^a-zA-Z0-9\-_\s.#]/g, '');
                    var props = parts[1].trim().split(';');
                    var validProps = '';
                    props.forEach(function(prop) {
                        prop = prop.trim();
                        if (!prop) return;
                        var propParts = prop.split(':');
                        if (propParts.length !== 2) return;
                        var propName = propParts[0].trim();
                        var propValue = propParts[1].trim();
                        if (allowedProps.includes(propName)) {
                            validProps += propName + ': ' + propValue + '; ';
                        }
                    });
                    if (validProps) {
                        sanitizedCss += selector + ' { ' + validProps + ' } ';
                    }
                });
            }
            $previewContainer.find('.swiper-wrapper').empty();
            $previewContainer.find('.swiper-pagination').css('display', pagination ? 'block' : 'none');
            $previewContainer.find('.swiper-button-prev, .swiper-button-next').css('display', navigation ? 'block' : 'none');
            cards.forEach(function(card) {
                if (card) {
                    $previewWrapper.append('<div class="swiper-slide" style="display:flex;justify-content:center;">' + card + '</div>');
                }
            });
            $previewWrapper.css('display', 'flex');
            var $style = $('#slidecrafterreborn-preview-style');
            if ($style.length) $style.remove();
            if (sanitizedCss) {
                $('<style id="slidecrafterreborn-preview-style">.slidecrafterreborn-slider-preview .swiper-slide { ' + sanitizedCss + ' }</style>').appendTo('head');
            }
            if ($previewContainer.data('swiper')) {
                $previewContainer.data('swiper').destroy(true, true);
                $previewContainer.removeData('swiper');
            }
            function initSwiper() {
                if (typeof Swiper === 'undefined') {
                    slidecrafterreborn_log('Swiper is not loaded for preview, retrying...', 'error');
                    setTimeout(initSwiper, 100);
                    return;
                }
                var swiperInstance = new Swiper($previewContainer[0], {
                    slidesPerView: slidesPerView,
                    slidesPerGroup: 1,
                    spaceBetween: spaceBetween,
                    loop: loop,
                    loopAdditionalSlides: 1,
                    effect: animationType,
                    pagination: pagination ? { el: '.slidecrafterreborn-pagination-preview', clickable: true } : false,
                    navigation: navigation ? { nextEl: '.swiper-button-next', prevEl: '.swiper-button-prev' } : false,
                    keyboard: { enabled: true, onlyInViewport: true },
                    a11y: { enabled: true },
                    autoplay: autoplay ? { delay: transitionSpeed, disableOnInteraction: false, pauseOnMouseEnter: false } : false,
                    cubeEffect: { shadow: false, slideShadows: false },
                    fadeEffect: { crossFade: true },
                    breakpoints: {
                        768: { slidesPerView: slidesPerView, spaceBetween: spaceBetween / 2 },
                        1024: { slidesPerView: slidesPerView, spaceBetween: spaceBetween }
                    }
                });
                $previewContainer.data('swiper', swiperInstance);
            }
            initSwiper();
        }
        var timeout;
        function debounceUpdate() {
            clearTimeout(timeout);
            timeout = setTimeout(updatePreview, 300);
        }
        $('#slidecrafterreborn-cards').on('input', 'textarea[name="cards[]"]', debounceUpdate);
        $cssInput.on('input', debounceUpdate);
        $slidesPerViewInput.on('change', updatePreview);
        $spaceBetweenInput.on('input', debounceUpdate);
        $loopInput.on('change', updatePreview);
        $paginationInput.on('change', updatePreview);
        $navigationInput.on('change', updatePreview);
        $autoplayInput.on('change', updatePreview);
        $transitionSpeedInput.on('input', debounceUpdate);
        $animationTypeInput.on('change', updatePreview);
        $('#add-card').on('click', function() {
            setTimeout(function() {
                updatePreview();
            }, 100);
        });
        updatePreview();
    });
})(jQuery);
