document.addEventListener('DOMContentLoaded', function() {
    console.log('Slide Crafter Reborn: shortcode.js loaded');
    function initSwiper(uniqueId, config) {
        const swiperContainer = document.getElementById(uniqueId);
        if (swiperContainer && swiperContainer.getAttribute('data-swiper-initialized') === 'false') {
            swiperContainer.setAttribute('data-swiper-initialized', 'true');
        }
        if (typeof Swiper === 'undefined') {
            console.error('Swiper is not loaded for frontend, retrying...');
            setTimeout(function() { initSwiper(uniqueId, config); }, 100);
            return;
        }
        new Swiper(`#${uniqueId}`, config);
        console.log(`Slide Crafter Reborn: Swiper initialized for ${uniqueId}`);
    }
    if (typeof slidecrafterrebornSwiperConfig !== 'undefined') {
        initSwiper(slidecrafterrebornSwiperConfig.uniqueId, slidecrafterrebornSwiperConfig.config);
    }
});
