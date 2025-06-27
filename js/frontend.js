document.addEventListener('DOMContentLoaded', () => {
    function initSwiper() {
        if (typeof Swiper === 'undefined') {
            console.error('Swiper is not loaded for frontend, retrying...');
            setTimeout(initSwiper, 100);
            return;
        }
        document.querySelectorAll('.slidecrafterreborn-slider').forEach(slider => {
            const settings = slider.dataset.settings ? JSON.parse(slider.dataset.settings) : {};
            const slidesPerView = settings.animation_type === 'cube' ? 1 : (settings.slides_per_view || 2);
            const cardCount = slider.querySelectorAll('.swiper-slide').length;
            const finalSlidesPerView = cardCount < slidesPerView ? cardCount : slidesPerView;
            new Swiper(slider, {
                slidesPerView: finalSlidesPerView,
                spaceBetween: settings.space_between || 20,
                loop: true,
                loopAdditionalSlides: cardCount || 1,
                effect: settings.animation_type || 'slide',
                pagination: settings.pagination ? { el: slider.querySelector('.slidecrafterreborn-pagination'), clickable: true } : false,
                navigation: settings.navigation ? { nextEl: slider.querySelector('.swiper-button-next'), prevEl: slider.querySelector('.swiper-button-prev') } : false,
                autoplay: settings.autoplay ? { delay: settings.transition_speed || 3000, disableOnInteraction: false, pauseOnMouseEnter: false } : false,
                cubeEffect: { shadow: false, slideShadows: false },
                fadeEffect: { crossFade: true },
                breakpoints: {
                    768: { slidesPerView: finalSlidesPerView, spaceBetween: (settings.space_between || 20) / 2 },
                    1024: { slidesPerView: finalSlidesPerView, spaceBetween: settings.space_between || 20 }
                }
            });
        });
    }
    initSwiper();
});
