/**
 * HyperKit — Logo Carousel
 * Swiper init. Reads the JSON config from data-config on each instance.
 * Safe to call multiple times (Elementor editor re-renders trigger this).
 */
(function ($) {
    'use strict';

    function initLogoCarousel($el) {
        if (typeof window.Swiper === 'undefined') {
            return;
        }

        var rawConfig = $el.attr('data-config') || '{}';
        var c;
        try {
            c = JSON.parse(rawConfig);
        } catch (e) {
            return;
        }

        // Tear down any previous instance bound to this element.
        if ($el.data('hk-lc-swiper') && typeof $el.data('hk-lc-swiper').destroy === 'function') {
            try { $el.data('hk-lc-swiper').destroy(true, true); } catch (e) {}
            $el.removeData('hk-lc-swiper');
        }

        var $container = $el.find('.hk-lc-swiper').first();
        if (!$container.length) return;

        var settings = {
            slidesPerView: c.slidesPerView || 5,
            spaceBetween:  typeof c.spaceBetween === 'number' ? c.spaceBetween : 30,
            speed:         c.speed || 800,
            loop:          !!c.loop,
            allowTouchMove: !!c.mouseDrag,
            grabCursor:    !!c.mouseDrag,
            watchOverflow: true,
            breakpoints: {
                0: {
                    slidesPerView: c.slidesPerViewMobile || 2,
                    spaceBetween:  typeof c.spaceBetweenMobile === 'number' ? c.spaceBetweenMobile : (c.spaceBetween || 30)
                },
                768: {
                    slidesPerView: c.slidesPerViewTablet || 3,
                    spaceBetween:  typeof c.spaceBetweenTablet === 'number' ? c.spaceBetweenTablet : (c.spaceBetween || 30)
                },
                1024: {
                    slidesPerView: c.slidesPerView || 5,
                    spaceBetween:  typeof c.spaceBetween === 'number' ? c.spaceBetween : 30
                }
            }
        };

        if (c.autoplay) {
            settings.autoplay = {
                delay: c.autoplayDelay || 3000,
                pauseOnMouseEnter: !!c.pauseOnHover,
                disableOnInteraction: false
            };
        }

        if (c.showArrows) {
            settings.navigation = {
                prevEl: $el.find('.hk-lc-arrow--prev')[0],
                nextEl: $el.find('.hk-lc-arrow--next')[0],
                disabledClass: 'swiper-button-disabled'
            };
        }

        if (c.showDots) {
            settings.pagination = {
                el: $container.find('.swiper-pagination')[0],
                clickable: true
            };
        }

        var instance = new window.Swiper($container[0], settings);
        $el.data('hk-lc-swiper', instance);
    }

    function initAll(scope) {
        var $scope = scope ? $(scope) : $(document);
        $scope.find('.hk-logo-carousel').each(function () {
            initLogoCarousel($(this));
        });
    }

    $(function () {
        initAll();
    });

    // Re-init inside Elementor's preview iframe on edit/save.
    $(window).on('elementor/frontend/init', function () {
        if (window.elementorFrontend && window.elementorFrontend.hooks) {
            window.elementorFrontend.hooks.addAction(
                'frontend/element_ready/hk_logo_carousel.default',
                function ($scope) { initAll($scope); }
            );
        }
    });
})(jQuery);
