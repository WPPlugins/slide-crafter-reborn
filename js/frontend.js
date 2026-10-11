/**
 * Slide Crafter Reborn — front-end controller.
 *
 * One script for every slider on the page (and for the live preview in the
 * editor). Each slider carries its configuration in a data-scr attribute that
 * PHP generated from the saved settings.
 */
(function (window, document) {
    'use strict';

    if (window.SlideCrafterReborn && window.SlideCrafterReborn.version) {
        return;
    }

    var L = window.slidecrafterrebornFront || {};
    // Breakpoints are measured on the slider's own width (not the window's),
    // so a slider in a narrow column behaves like a slider on a small screen.
    var BP_TABLET = 560;
    var BP_DESKTOP = 900;
    var MULTI = { slide: true, coverflow: true };
    var reducedQuery = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)') : null;

    function txt(key, fallback) {
        return L[key] || fallback;
    }

    function readConfig(root) {
        try {
            return JSON.parse(root.getAttribute('data-scr') || '{}') || {};
        } catch (e) {
            return {};
        }
    }

    function toInt(value, fallback) {
        var n = parseInt(value, 10);
        return isNaN(n) ? fallback : n;
    }

    /**
     * Translate the saved configuration into Swiper parameters.
     * Effects that can only show one card at a time (fade, cube, flip, cards)
     * are pinned to one card at every breakpoint — that was the cause of the
     * overlapping cards on tablets in earlier versions.
     */
    function buildParams(cfg, slideCount, refs) {
        var effect = cfg.effect || 'slide';
        var multi = !!MULTI[effect];
        var spv = (cfg.spv || [3, 2, 1]).map(function (n) { return Math.max(1, toInt(n, 1)); });
        var cap = function (n) { return multi ? Math.max(1, Math.min(n || 1, slideCount)) : 1; };
        var desktop = cap(spv[0]);
        var tablet = cap(spv[1] || desktop);
        var mobile = cap(spv[2] || 1);
        var gap = multi ? Math.max(0, toInt(cfg.gap, 20)) : 0;
        var reduced = !!(reducedQuery && reducedQuery.matches);
        var maxSpv = Math.max(desktop, tablet, mobile);
        var loop = !!cfg.loop && slideCount > maxSpv && (effect !== 'coverflow' || slideCount >= maxSpv * 2);

        var params = {
            effect: effect,
            speed: reduced ? 0 : (effect === 'slide' ? 550 : 800),
            slidesPerView: mobile,
            spaceBetween: Math.min(gap, 12),
            breakpointsBase: 'container',
            loop: loop,
            rewind: !loop,
            centeredSlides: effect === 'coverflow',
            grabCursor: true,
            watchOverflow: true,
            watchSlidesProgress: true,
            observer: true,
            observeParents: true,
            threshold: 4,
            keyboard: { enabled: false },
            a11y: {
                enabled: true,
                prevSlideMessage: txt('prev', 'Previous slide'),
                nextSlideMessage: txt('next', 'Next slide'),
                firstSlideMessage: txt('first', 'This is the first slide'),
                lastSlideMessage: txt('last', 'This is the last slide'),
                paginationBulletMessage: txt('bullet', 'Go to slide {{index}}'),
                slideLabelMessage: txt('slideLabel', '{{index}} / {{slidesLength}}'),
                itemRoleDescriptionMessage: txt('slide', 'slide'),
                slideRole: 'group'
            },
            fadeEffect: { crossFade: true },
            cubeEffect: { shadow: false, slideShadows: false },
            flipEffect: { slideShadows: false, limitRotation: true },
            cardsEffect: { slideShadows: false, perSlideOffset: 9, perSlideRotate: 2, rotate: true },
            coverflowEffect: { rotate: 24, stretch: 0, depth: 110, modifier: 1, slideShadows: false }
        };

        params.breakpoints = {};
        params.breakpoints[BP_TABLET] = { slidesPerView: tablet, spaceBetween: Math.min(gap, 16) };
        params.breakpoints[BP_DESKTOP] = { slidesPerView: desktop, spaceBetween: gap };

        if (cfg.navigation && refs.prev && refs.next) {
            params.navigation = { prevEl: refs.prev, nextEl: refs.next };
        }
        if (cfg.pagination && refs.pagination) {
            params.pagination = { el: refs.pagination, clickable: true };
        }
        if (cfg.autoplay && !reduced) {
            params.autoplay = {
                delay: Math.max(1000, toInt(cfg.delay, 3500)),
                disableOnInteraction: false,
                pauseOnMouseEnter: cfg.pauseHover !== false
            };
        }
        return params;
    }

    function init(root, overrideConfig) {
        if (!root) { return null; }
        if (root.__scr) { return root.__scr.swiper; }

        var viewport = root.querySelector('.scr-slider__viewport');
        if (!viewport) { return null; }

        if (typeof window.Swiper === 'undefined') {
            root.__scrTries = (root.__scrTries || 0) + 1;
            if (root.__scrTries < 60) {
                setTimeout(function () { init(root, overrideConfig); }, 100);
            }
            return null;
        }

        var cfg = overrideConfig || readConfig(root);
        var slideCount = viewport.querySelectorAll('.swiper-wrapper > .swiper-slide').length;
        if (!slideCount) { return null; }

        var refs = {
            prev: root.querySelector('.scr-nav--prev'),
            next: root.querySelector('.scr-nav--next'),
            pagination: root.querySelector('.scr-pagination'),
            toggle: root.querySelector('.scr-autoplay-toggle')
        };

        var params = buildParams(cfg, slideCount, refs);
        var swiper = new window.Swiper(viewport, params);
        root.setAttribute('data-swiper-initialized', 'true');

        var state = {
            userPaused: false,
            offscreen: false,
            focused: false,
            reduced: !!(reducedQuery && reducedQuery.matches)
        };
        var observers = [];
        var cleanups = [];

        function wantAutoplay() {
            return !!cfg.autoplay && !state.userPaused && !state.offscreen && !state.focused && !state.reduced;
        }

        function paintToggle() {
            if (!refs.toggle) { return; }
            var playing = !state.userPaused && !state.reduced;
            refs.toggle.hidden = state.reduced;
            refs.toggle.setAttribute('data-state', playing ? 'playing' : 'paused');
            refs.toggle.setAttribute('aria-label', playing ? txt('pause', 'Pause autoplay') : txt('play', 'Start autoplay'));
        }

        function syncAutoplay() {
            if (!swiper.autoplay || swiper.destroyed) { return; }
            var want = wantAutoplay();
            if (want && !swiper.autoplay.running) {
                swiper.autoplay.start();
            } else if (!want && swiper.autoplay.running) {
                swiper.autoplay.stop();
            }
            paintToggle();
        }

        // Keyboard arrows only act while focus is inside this slider.
        function onFocusIn() {
            state.focused = true;
            if (swiper.keyboard) { swiper.keyboard.enable(); }
            syncAutoplay();
        }
        function onFocusOut(e) {
            if (e.relatedTarget && root.contains(e.relatedTarget)) { return; }
            state.focused = false;
            if (swiper.keyboard) { swiper.keyboard.disable(); }
            syncAutoplay();
        }
        root.addEventListener('focusin', onFocusIn);
        root.addEventListener('focusout', onFocusOut);
        cleanups.push(function () {
            root.removeEventListener('focusin', onFocusIn);
            root.removeEventListener('focusout', onFocusOut);
        });

        if (refs.toggle) {
            var onToggle = function () {
                state.userPaused = !state.userPaused;
                syncAutoplay();
            };
            refs.toggle.addEventListener('click', onToggle);
            cleanups.push(function () { refs.toggle.removeEventListener('click', onToggle); });
        }

        // Do not animate what nobody can see.
        if (cfg.autoplay && 'IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                state.offscreen = !entries[0].isIntersecting;
                syncAutoplay();
            }, { threshold: 0.15 });
            io.observe(root);
            observers.push(io);
        }

        if (reducedQuery) {
            var onReduced = function (e) {
                state.reduced = e.matches;
                syncAutoplay();
            };
            if (reducedQuery.addEventListener) {
                reducedQuery.addEventListener('change', onReduced);
                cleanups.push(function () { reducedQuery.removeEventListener('change', onReduced); });
            }
        }

        if (document.fonts && document.fonts.ready) {
            document.fonts.ready.then(function () {
                if (!swiper.destroyed) { swiper.update(); }
            });
        }

        syncAutoplay();

        root.__scr = {
            swiper: swiper,
            destroy: function () {
                observers.forEach(function (o) { o.disconnect(); });
                cleanups.forEach(function (fn) { fn(); });
                if (!swiper.destroyed) { swiper.destroy(true, true); }
                root.setAttribute('data-swiper-initialized', 'false');
                delete root.__scr;
            }
        };
        return swiper;
    }

    function destroy(root) {
        if (root && root.__scr) { root.__scr.destroy(); }
    }

    function initAll(context) {
        var scope = context || document;
        var list = scope.querySelectorAll ? scope.querySelectorAll('.scr-slider[data-scr]') : [];
        Array.prototype.forEach.call(list, function (root) { init(root); });
    }

    window.SlideCrafterReborn = {
        version: '2.0.0',
        init: init,
        destroy: destroy,
        initAll: initAll,
        buildParams: buildParams
    };

    function boot() {
        initAll(document);
        // Sliders injected later (AJAX, page builders, popups, tabs…).
        if ('MutationObserver' in window && document.body) {
            var timer;
            new MutationObserver(function () {
                clearTimeout(timer);
                timer = setTimeout(function () { initAll(document); }, 60);
            }).observe(document.body, { childList: true, subtree: true });
        }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot);
    } else {
        boot();
    }
}(window, document));
