/**
 * HyperKit Lifted Carousel.
 *
 * Initializes a Swiper instance with centered slides. The center
 * slide gets Swiper's `swiper-slide-active` class, which CSS uses to
 * lift the card up and fade in its content beneath.
 *
 * Click-to-focus: any card can be clicked to slide its slide into
 * the center. Swiper exposes `slideToClickedSlide` for this, but
 * since each card is a <button> nested in the slide and Swiper's
 * own click handler is on the slide, the built-in option works.
 *
 * Per-breakpoint gap is the only responsive value passed through —
 * card width and height are driven by Elementor selectors directly.
 */
(function () {
	'use strict';

	function init(root) {
		if (root._hkLcInited) return;

		var cfg;
		try {
			cfg = JSON.parse(root.getAttribute('data-hk-lc') || '{}');
		} catch (e) { return; }
		if (!cfg) return;

		if (typeof Swiper === 'undefined') {
			window.addEventListener('load', function () { init(root); }, { once: true });
			return;
		}

		var viewport = root.querySelector('.hk-lc__viewport.swiper');
		if (!viewport) return;

		root._hkLcInited = true;

		var pmm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
		var prefersReducedMotion = pmm && pmm.matches;

		// Per-breakpoint gap. We map our (mobile / tablet / desktop)
		// onto Swiper's min-width keys: 0 / 768 / 1025.
		var gap = cfg.gap || { desktop: 24, tablet: 18, mobile: 14 };

		var options = {
			slidesPerView: 'auto',         // each slide sizes itself via CSS width
			centeredSlides: true,           // active slide centered in viewport
			spaceBetween:  gap.mobile,
			breakpoints: {
				0:    { spaceBetween: gap.mobile  },
				768:  { spaceBetween: gap.tablet  },
				1025: { spaceBetween: gap.desktop },
			},
			speed:        prefersReducedMotion ? 0 : cfg.speed,
			loop:         !!cfg.loop,
			grabCursor:   true,
			watchSlidesProgress: true,
			a11y: { enabled: true },
			slideToClickedSlide: !!cfg.clickToFocus,
		};

		// Autoplay.
		if (cfg.autoplay && !prefersReducedMotion) {
			options.autoplay = {
				delay:                cfg.autoplayDelay,
				disableOnInteraction: false,
				pauseOnMouseEnter:    !!cfg.pauseOnHover,
			};
		}

		// Keyboard.
		if (cfg.keyboard) {
			options.keyboard = {
				enabled:        true,
				onlyInViewport: true,
			};
		}

		// Arrows. PHP always emits both arrow buttons unless arrows_when
		// is 'never', so we can wire navigation here when the elements
		// exist. CSS hides them in mobile-only mode above the breakpoint.
		var prevEl = root.querySelector('[data-hk-lc-prev]');
		var nextEl = root.querySelector('[data-hk-lc-next]');
		if (prevEl && nextEl) {
			options.navigation = {
				prevEl: prevEl,
				nextEl: nextEl,
			};
		}

		var swiper;
		try {
			swiper = new Swiper(viewport, options);
		} catch (e) {
			root._hkLcInited = false;
			return;
		}

		root._hkLcDestroy = function () {
			try { swiper.destroy(true, true); } catch (e) {}
			root._hkLcInited = false;
		};
	}

	function initAll(scope) {
		var root = scope || document;
		var nodes = root.querySelectorAll ? root.querySelectorAll('.hk-lc[data-hk-lc]') : [];
		nodes.forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	// Elementor editor re-render hook.
	if (typeof jQuery !== 'undefined') {
		jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && elementorFrontend.hooks) {
				elementorFrontend.hooks.addAction(
					'frontend/element_ready/hk_lifted_carousel.default',
					function ($scope) {
						var prev = $scope[0].querySelector('.hk-lc[data-hk-lc]');
						if (prev && prev._hkLcDestroy) prev._hkLcDestroy();
						initAll($scope[0]);
					}
				);
			}
		});
	}
})();
