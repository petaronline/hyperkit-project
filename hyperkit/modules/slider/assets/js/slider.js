/**
 * HyperKit Slider.
 *
 * Initializes Swiper with the config emitted by PHP via the
 * `data-hk-sl` attribute on the root element.
 *
 * Each instance is scoped to a .hk-sl root. Multiple sliders on a
 * page get independent Swiper instances.
 *
 * Re-init triggers:
 *   - DOMContentLoaded / load (first paint)
 *   - Elementor's frontend/element_ready/hk_slider.default
 *     (editor re-renders and AJAX-loaded sections)
 */
(function () {
	'use strict';

	function init(root) {
		if (root._hkSlInited) return;

		// Read config.
		var cfg;
		try {
			cfg = JSON.parse(root.getAttribute('data-hk-sl') || '{}');
		} catch (e) { return; }
		if (!cfg || !cfg.breakpoints) return;

		// Require Swiper to be loaded.
		if (typeof Swiper === 'undefined') {
			// Try again after window load — Swiper may still be loading.
			window.addEventListener('load', function () { init(root); }, { once: true });
			return;
		}

		var viewport = root.querySelector('.hk-sl__viewport.swiper');
		if (!viewport) return;

		// Mark inited early so we don't double-init if both
		// DOMContentLoaded and the Elementor hook fire.
		root._hkSlInited = true;

		// Map our pagination type to Swiper's `type` value.
		var paginationType = 'bullets';
		if (cfg.pagination === 'progress') paginationType = 'progressbar';
		else if (cfg.pagination === 'numbers') paginationType = 'fraction';

		// Per-breakpoint settings. Swiper's `breakpoints` keys are
		// min-widths; map ours (mobile / tablet / desktop) onto them.
		// We use 0 as the mobile floor, 768 as tablet, 1025 as desktop.
		var bp = cfg.breakpoints;
		var swiperBreakpoints = {
			0: {
				slidesPerView: bp.mobile.slidesPerView,
				spaceBetween:  bp.mobile.gap,
			},
			768: {
				slidesPerView: bp.tablet.slidesPerView,
				spaceBetween:  bp.tablet.gap,
			},
			1025: {
				slidesPerView: bp.desktop.slidesPerView,
				spaceBetween:  bp.desktop.gap,
			},
		};

		// Reduced-motion: disable autoplay and shorten transitions.
		var pmm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
		var prefersReducedMotion = pmm && pmm.matches;

		var swiperOptions = {
			// Default falls back to mobile settings — overridden by
			// `breakpoints` once the viewport is measured.
			slidesPerView: bp.mobile.slidesPerView,
			spaceBetween:  bp.mobile.gap,
			breakpoints:   swiperBreakpoints,

			speed:       prefersReducedMotion ? 0 : cfg.speed,
			loop:        !!cfg.loop,
			grabCursor:  !!cfg.grabCursor,
			a11y: {
				enabled: true,
			},
			watchSlidesProgress: true,

			// One card or full page at a time.
			slidesPerGroup: cfg.scrollStep === 'page' ? bp.mobile.slidesPerView : 1,
		};

		// For scrollStep=page we also need per-breakpoint
		// slidesPerGroup so the page-jump matches the visible count.
		if (cfg.scrollStep === 'page') {
			Object.keys(swiperBreakpoints).forEach(function (k) {
				swiperBreakpoints[k].slidesPerGroup = swiperBreakpoints[k].slidesPerView;
			});
		}

		// Autoplay.
		if (cfg.autoplay && !prefersReducedMotion) {
			swiperOptions.autoplay = {
				delay:                cfg.autoplayDelay,
				disableOnInteraction: false,
				pauseOnMouseEnter:    !!cfg.pauseOnHover,
			};
		}

		// Keyboard.
		if (cfg.keyboard) {
			swiperOptions.keyboard = {
				enabled:        true,
				onlyInViewport: true,
			};
		}

		// Pagination.
		if (cfg.pagination) {
			var pagEl = root.querySelector('[data-hk-sl-pagination]');
			if (pagEl) {
				swiperOptions.pagination = {
					el:        pagEl,
					type:      paginationType,
					clickable: true,
				};
			}
		}

		// Arrows.
		if (cfg.arrows) {
			var prevEl = root.querySelector('[data-hk-sl-prev]');
			var nextEl = root.querySelector('[data-hk-sl-next]');
			if (prevEl && nextEl) {
				swiperOptions.navigation = {
					prevEl: prevEl,
					nextEl: nextEl,
				};
			}
		}

		var swiper;
		try {
			swiper = new Swiper(viewport, swiperOptions);
		} catch (e) {
			// Swiper construction failed — leave the slides in their
			// flat fallback state (visible as a horizontally scrolling
			// wrapper). Re-allow init if something fixes the root.
			root._hkSlInited = false;
			return;
		}

		// Cleanup hook (best-effort; Elementor will swap the DOM on
		// re-render so we don't strictly need this, but it's polite).
		root._hkSlDestroy = function () {
			try { swiper.destroy(true, true); } catch (e) {}
			root._hkSlInited = false;
		};
	}

	function initAll(scope) {
		var root = scope || document;
		var nodes = root.querySelectorAll ? root.querySelectorAll('.hk-sl[data-hk-sl]') : [];
		nodes.forEach(init);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	// Elementor frontend re-render hook.
	if (typeof jQuery !== 'undefined') {
		jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && elementorFrontend.hooks) {
				elementorFrontend.hooks.addAction(
					'frontend/element_ready/hk_slider.default',
					function ($scope) {
						// Tear down any previous instance on this scope.
						var prev = $scope[0].querySelector('.hk-sl[data-hk-sl]');
						if (prev && prev._hkSlDestroy) prev._hkSlDestroy();
						initAll($scope[0]);
					}
				);
			}
		});
	}
})();
