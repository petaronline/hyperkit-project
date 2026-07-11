/* HyperStudio Team Carousel — frontend init
 * Reads data-config from each .hstc-team-carousel and boots a Swiper.
 * Re-runs in Elementor editor on widget edit/preview.
 */
(function () {
	'use strict';

	var hstcInstances = {};

	function destroyInstance(el) {
		var id = el.getAttribute('data-widget-id');
		if (id && hstcInstances[id]) {
			try { hstcInstances[id].destroy(true, true); } catch (e) {}
			delete hstcInstances[id];
		}
	}

	function initOne(el) {
		if (!el || !window.Swiper) return;

		// Tear down a previous instance for this element.
		destroyInstance(el);

		var raw = el.getAttribute('data-config') || '{}';
		var cfg = {};
		try { cfg = JSON.parse(raw); } catch (e) { cfg = {}; }

		var swiperEl = el.querySelector('.hstc-swiper');
		if (!swiperEl) return;

		var prevBtn = el.querySelector('.hstc-arrow-prev');
		var nextBtn = el.querySelector('.hstc-arrow-next');
		var pagEl   = el.querySelector('.swiper-pagination');

		var spv = parseInt(cfg.slidesPerView, 10) || 5;
		var spvT = parseInt(cfg.slidesPerViewTablet, 10) || Math.max(1, Math.min(spv, 3));
		var spvM = parseInt(cfg.slidesPerViewMobile, 10) || 1;

		var options = {
			slidesPerView: spvM,
			spaceBetween: parseInt(cfg.spaceBetween, 10) || 15,
			speed: parseInt(cfg.speed, 10) || 1000,
			loop: !!cfg.loop,
			centeredSlides: !!cfg.centeredSlides,
			centerInsufficientSlides: true, /* center slides when fewer items than slots */
			allowTouchMove: cfg.mouseDrag !== false,
			autoHeight: !!cfg.autoHeight,
			watchOverflow: true,
			breakpoints: {
				768:  { slidesPerView: spvT, spaceBetween: parseInt(cfg.spaceBetween, 10) || 15 },
				1024: { slidesPerView: spv,  spaceBetween: parseInt(cfg.spaceBetween, 10) || 15 }
			}
		};

		if (cfg.autoplay) {
			options.autoplay = {
				delay: parseInt(cfg.autoplayDelay, 10) || 4000,
				disableOnInteraction: false,
				pauseOnMouseEnter: !!cfg.pauseOnHover
			};
		}

		if (cfg.showArrows && prevBtn && nextBtn) {
			options.navigation = { prevEl: prevBtn, nextEl: nextBtn };
		}

		if (cfg.showDots && pagEl) {
			options.pagination = { el: pagEl, clickable: true };
		}

		var instance = new Swiper(swiperEl, options);

		var widgetId = el.getAttribute('data-widget-id');
		if (widgetId) {
			hstcInstances[widgetId] = instance;
		}

		// Linked carousels (Connected Widgets Settings).
		if (cfg.controllerFor) {
			// This carousel drives another by carouselId.
			var targetSel = '.hstc-team-carousel[data-config*="' + cfg.controllerFor + '"]';
			document.querySelectorAll(targetSel).forEach(function (target) {
				try {
					var targetCfg = JSON.parse(target.getAttribute('data-config') || '{}');
					if (targetCfg.carouselId === cfg.controllerFor) {
						var targetId = target.getAttribute('data-widget-id');
						if (targetId && hstcInstances[targetId]) {
							instance.controller.control = hstcInstances[targetId];
						}
					}
				} catch (e) {}
			});
		}
	}

	function initAll(scope) {
		var root = scope || document;
		root.querySelectorAll('.hstc-team-carousel').forEach(initOne);
	}

	// Initial boot.
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(); });
	} else {
		initAll();
	}

	// Elementor frontend hook.
	if (window.elementorFrontend && window.elementorFrontend.hooks) {
		window.elementorFrontend.hooks.addAction(
			'frontend/element_ready/hstc_team_carousel.default',
			function ($scope) {
				if ($scope && $scope[0]) {
					$scope[0].querySelectorAll('.hstc-team-carousel').forEach(initOne);
				}
			}
		);
	}

	// Re-init after partial DOM changes (editor live preview).
	window.HSTC = { initAll: initAll, initOne: initOne, instances: hstcInstances };
})();
