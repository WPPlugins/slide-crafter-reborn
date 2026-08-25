document.addEventListener('DOMContentLoaded', function() {
    function slidecrafterreborn_log(message, level = 'log') {
        if (window.location.search.includes('debug=1')) {
            console[level](`Slide Crafter Reborn: ${message}`);
        }
    }

    function initSwiper(slider) {
        var uniqueId = slider.id;
        if (!uniqueId) {
            slidecrafterreborn_log('No unique ID for slider', 'error');
            return;
        }
        if (slider.getAttribute('data-swiper-initialized') === 'true') {
            return;
        }
        slider.setAttribute('data-swiper-initialized', 'true');
        if (typeof Swiper === 'undefined') {
            slidecrafterreborn_log('Swiper is not loaded for frontend, retrying...', 'error');
            setTimeout(function() { initSwiper(slider); }, 100);
            return;
        }
        var settings = slider.dataset.settings ? JSON.parse(slider.dataset.settings) : {};
        var slidesPerView = settings.animation_type === 'cube' ? 1 : (parseInt(settings.slidesPerView) || 3);
        var cardCount = slider.querySelectorAll('.swiper-slide').length;
        if (cardCount < slidesPerView) {
            slidesPerView = cardCount;
        }
        var prefersReduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var autoplayOn = !prefersReduced && (settings.autoplay === '1' || settings.autoplay === true);
        new Swiper('#' + uniqueId, {
            slidesPerView: slidesPerView,
            slidesPerGroup: 1,
            spaceBetween: parseInt(settings.spaceBetween) || 20,
            loop: settings.loop === '1' || settings.loop === true,
            loopAdditionalSlides: 1,
            initialSlide: 0,
            watchOverflow: true,
            watchSlidesProgress: true,
            preventClicks: false,
            updateOnWindowResize: true,
            observer: true,
            observeParents: true,
            effect: settings.animation_type || 'slide',
            pagination: settings.pagination === '1' || settings.pagination === true ? {
                el: '#' + uniqueId + ' .slidecrafterreborn-pagination',
                clickable: true,
                bulletClass: 'swiper-pagination-bullet',
                bulletActiveClass: 'swiper-pagination-bullet-active',
                renderBullet: function(index, className) {
                    return '<span class="' + className + '" tabindex="0" role="button" aria-label="Go to slide ' + (index + 1) + '"></span>';
                }
            } : false,
            navigation: settings.navigation === '1' || settings.navigation === true ? {
                nextEl: '#' + uniqueId + ' .swiper-button-next',
                prevEl: '#' + uniqueId + ' .swiper-button-prev'
            } : false,
            keyboard: { enabled: true, onlyInViewport: true },
            a11y: { enabled: true },
            autoplay: autoplayOn ? {
                delay: parseInt(settings.transition_speed) || 3000,
                disableOnInteraction: false,
                pauseOnMouseEnter: false
            } : false,
            cubeEffect: { shadow: false, slideShadows: false },
            fadeEffect: { crossFade: true },
            breakpoints: {
                480: { slidesPerView: 1, spaceBetween: 10 },
                768: { slidesPerView: 2, spaceBetween: 15 },
                1024: { slidesPerView: slidesPerView, spaceBetween: parseInt(settings.spaceBetween) || 20 }
            }
        });
        slidecrafterreborn_log('Swiper initialized for ' + uniqueId);
    }
    document.querySelectorAll('.slidecrafterreborn-slider').forEach(function(slider) {
        initSwiper(slider);
    });
});
