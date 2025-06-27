document.addEventListener('DOMContentLoaded', function() {
    function initSwiper(uniqueId, settings) {
        var swiperContainer = document.getElementById(uniqueId);
        if (swiperContainer && swiperContainer.getAttribute('data-swiper-initialized') === 'false') {
            swiperContainer.setAttribute('data-swiper-initialized', 'true');
        }
        if (typeof Swiper === 'undefined') {
            console.error('Swiper is not loaded for frontend, retrying...');
            setTimeout(() => initSwiper(uniqueId, settings), 100);
            return;
        }
        new Swiper('#' + uniqueId, {
            slidesPerView: settings.slidesPerView,
            slidesPerGroup: 1,
            spaceBetween: settings.spaceBetween,
            loop: true,
            loopAdditionalSlides: 1,
            initialSlide: 0,
            watchOverflow: true,
            watchSlidesProgress: true,
            preventClicks: false,
            updateOnWindowResize: true,
            observer: true,
            observeParents: true,
            effect: settings.animationType,
            pagination: settings.pagination ? { el: '#' + uniqueId + ' .slidecrafterreborn-pagination', clickable: true } : false,
            navigation: settings.navigation ? { nextEl: '#' + uniqueId + ' .swiper-button-next', prevEl: '#' + uniqueId + ' .swiper-button-prev' } : false,
            autoplay: settings.autoplay ? { delay: settings.transitionSpeed, disableOnInteraction: false, pauseOnMouseEnter: false } : false,
            cubeEffect: { shadow: false, slideShadows: false },
            fadeEffect: { crossFade: true },
            breakpoints: {
                480: { slidesPerView: 1, spaceBetween: 10 },
                768: { slidesPerView: 2, spaceBetween: 15 },
                1024: { slidesPerView: settings.slidesPerView, spaceBetween: settings.spaceBetween }
            }
        });
    }
    document.querySelectorAll('.slidecrafterreborn-slider').forEach(slider => {
        const uniqueId = slider.id;
        const settings = {
            slidesPerView: slider.dataset.slidesPerView || 2,
            spaceBetween: slider.dataset.spaceBetween || 20,
            animationType: slider.dataset.animationType || 'slide',
            pagination: slider.dataset.pagination === 'true',
            navigation: slider.dataset.navigation === 'true',
            autoplay: slider.dataset.autoplay === 'true',
            transitionSpeed: slider.dataset.transitionSpeed || 3000
        };
        initSwiper(uniqueId, settings);
    });
});