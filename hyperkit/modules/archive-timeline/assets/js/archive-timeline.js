/* Archive Timeline for Elementor — v1.2.2 */
(function ($) {
    'use strict';

    var TABLET_BREAKPOINT = 1025;
    var MOBILE_BREAKPOINT = 768;

    /* ------------------------------------------------------------ *
     * Viewport
     * ------------------------------------------------------------ */

    function getViewport() {
        var w = window.innerWidth;
        if (w < MOBILE_BREAKPOINT) return 'mobile';
        if (w < TABLET_BREAKPOINT) return 'tablet';
        return 'desktop';
    }

    function getSlideCount($el) {
        var ds = parseInt($el.data('slide-count'), 10);
        if (ds && ds > 0) return ds;
        return $el.find('.at-item').length;
    }

    function getSlidesForViewport($el) {
        var vp = getViewport();
        var slidesDesktop = parseInt($el.data('slides-desktop'), 10) || 9;
        var slidesTablet  = parseInt($el.data('slides-tablet'),  10) || 4;
        var slidesMobile  = Math.max(2, parseInt($el.data('slides-mobile'), 10) || 2);
        if (vp === 'mobile') return slidesMobile;
        if (vp === 'tablet') return slidesTablet;
        return slidesDesktop;
    }

    /**
     * Returns false when items fit comfortably without sliding — so few-item
     * cases get the centred static layout instead of being spread across the
     * whole container width.
     */
    function shouldUseSlick($el) {
        var slideCount = getSlideCount($el);
        var slidesAtVp = getSlidesForViewport($el);

        if (slideCount <= slidesAtVp) return false;

        var layout      = $el.data('layout') || 'static';
        var mobileForce = $el.data('mobile-force-slider') == 1;
        var vp          = getViewport();

        if (layout === 'slider')             return true;
        if (mobileForce && vp !== 'desktop') return true;
        return false;
    }

    /* ------------------------------------------------------------ *
     * Slick init / destroy
     * ------------------------------------------------------------ */

    function initSlick($el) {
        var slideCount    = getSlideCount($el);
        var slidesDesktop = parseInt($el.data('slides-desktop'), 10) || 9;
        var slidesTablet  = parseInt($el.data('slides-tablet'),  10) || 4;
        var slidesMobile  = Math.max(2, parseInt($el.data('slides-mobile'), 10) || 2);
        var arrows        = $el.data('arrows') == 1;
        var infinite      = $el.data('infinite') == 1;
        var rtl           = ($el.data('visual-direction') || '') === 'rtl';

        slidesDesktop = Math.max(1, Math.min(slidesDesktop, slideCount));
        slidesTablet  = Math.max(1, Math.min(slidesTablet,  slideCount));
        slidesMobile  = Math.max(1, Math.min(slidesMobile,  slideCount));

        var initialMax = Math.max(0, slideCount - slidesDesktop);
        var initial    = Math.min(initialMax, parseInt($el.data('initial-slide'), 10) || 0);

        $el.slick({
            slidesToShow:   slidesDesktop,
            slidesToScroll: 1,
            arrows:         arrows,
            dots:           false,
            infinite:       infinite,
            initialSlide:   initial,
            rtl:            rtl,
            responsive: [
                { breakpoint: TABLET_BREAKPOINT, settings: { slidesToShow: slidesTablet } },
                { breakpoint: MOBILE_BREAKPOINT, settings: { slidesToShow: slidesMobile } }
            ]
        });
    }

    function destroySlick($el) {
        if ($el.hasClass('slick-initialized')) {
            try { $el.slick('unslick'); } catch (e) {}
        }
    }

    /* ------------------------------------------------------------ *
     * Head detection via canvas pixel analysis
     * Finds the densest opaque rows in the marker image (the "head")
     * and returns its vertical centre as a fraction of image height.
     * Falls back gracefully on CORS errors.
     * ------------------------------------------------------------ */

    var headRatioCache = {};

    function analyzeMarker(src, callback) {
        if (!src) { callback(null); return; }
        if (headRatioCache.hasOwnProperty(src)) {
            callback(headRatioCache[src]);
            return;
        }

        var img = new Image();
        img.crossOrigin = 'anonymous';

        img.onload = function () {
            try {
                var w = img.naturalWidth;
                var h = img.naturalHeight;
                if (!w || !h) { callback(null); return; }

                var canvas = document.createElement('canvas');
                canvas.width = w;
                canvas.height = h;
                var ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0);
                var data = ctx.getImageData(0, 0, w, h).data;

                var rowCounts = new Array(h);
                var maxCount = 0;
                for (var y = 0; y < h; y++) {
                    var c = 0;
                    var rowStart = y * w * 4 + 3;
                    for (var x = 0; x < w; x++) {
                        if (data[rowStart + x * 4] > 128) c++;
                    }
                    rowCounts[y] = c;
                    if (c > maxCount) maxCount = c;
                }

                if (maxCount === 0) { callback(null); return; }

                var headStart = -1, headEnd = -1;
                var threshold = maxCount * 0.7;
                for (var y2 = 0; y2 < h; y2++) {
                    if (rowCounts[y2] >= threshold) {
                        if (headStart === -1) headStart = y2;
                        headEnd = y2;
                    }
                }

                if (headStart === -1) { callback(null); return; }

                var ratio = ((headStart + headEnd) / 2) / h;
                headRatioCache[src] = ratio;
                callback(ratio);
            } catch (e) {
                headRatioCache[src] = null;
                callback(null);
            }
        };

        img.onerror = function () {
            headRatioCache[src] = null;
            callback(null);
        };

        img.src = src;
    }

    function measureLine($el) {
        var $item = $el.hasClass('slick-initialized')
            ? $el.find('.slick-slide:not(.slick-cloned)').first().find('.at-item').first()
            : $el.find('.at-item').first();
        if (!$item.length) return;

        var $head = $item.find('.at-img--default, .at-icon--default, .at-img-mask.at-img--default').first();
        if (!$head.length) return;

        function applyRatio(ratio) {
            if (ratio === null || isNaN(ratio)) ratio = 0.22;

            var headW = $head.outerWidth();
            var headH = $head.outerHeight();
            if (headH && headW && (headH / headW) <= 1.2) ratio = 0.5;

            var headTopRel = ($head.offset() && $el.offset())
                ? ($head.offset().top - $el.offset().top)
                : 0;
            if (!headH) return;

            var lineY = headTopRel + (headH * ratio);

            $el[0].style.setProperty('--at-line-top', lineY + 'px');

            // Belt-and-braces: also push the value directly onto the
            // arrow elements, in case CSS variable inheritance is being
            // overridden somewhere downstream.
            $el.find('> .slick-prev, > .slick-next').css({
                top: lineY + 'px',
                marginTop: 0,
                transform: 'translateY(-50%)'
            });
        }

        if ($head.is('img')) {
            var src = $head.attr('src');
            analyzeMarker(src, applyRatio);
            if (headRatioCache.hasOwnProperty(src)) {
                applyRatio(headRatioCache[src]);
            } else {
                applyRatio(null);
            }
        } else {
            applyRatio(null);
        }
    }

    function measureWhenReady($el) {
        measureLine($el);
        $el.find('img').each(function () {
            if (!this.complete) {
                $(this).one('load', function () { measureLine($el); });
            }
        });
    }

    /* ------------------------------------------------------------ *
     * Lifecycle
     * ------------------------------------------------------------ */

    function manage($el) {
        if (!$el.length) return;
        var should = shouldUseSlick($el);
        var is     = $el.hasClass('slick-initialized');

        // Toggle layout class to match what we'll actually render.
        // Static class centres the item group; slider class is for Slick.
        if (should) {
            $el.removeClass('at-layout-static').addClass('at-layout-slider');
        } else {
            $el.removeClass('at-layout-slider').addClass('at-layout-static');
        }

        if (should && !is) {
            initSlick($el);
        } else if (!should && is) {
            destroySlick($el);
        } else if (should && is) {
            try { $el.slick('setPosition'); } catch (e) {}
        }

        measureWhenReady($el);
    }

    function manageAll() {
        $('.at-container').each(function () { manage($(this)); });
    }

    $(function () { manageAll(); });

    var resizeTimer;
    $(window).on('resize orientationchange', function () {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(manageAll, 200);
    });

    $(window).on('elementor/frontend/init', function () {
        if (typeof elementorFrontend === 'undefined') return;
        elementorFrontend.hooks.addAction(
            'frontend/element_ready/archive_timeline.default',
            function ($scope) {
                var $el = $scope.find('.at-container');
                if ($el.length) setTimeout(function () { manage($el); }, 50);
            }
        );
    });

})(jQuery);
