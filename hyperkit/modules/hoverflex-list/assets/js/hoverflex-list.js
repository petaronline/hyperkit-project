/**
 * HyperKit — HoverFlex List
 *
 * Behavior:
 *   • Desktop / pointer devices: pure CSS hover handles everything,
 *     this script is dormant.
 *   • Touch-only devices: tap to open a row (reveals description +
 *     image), tap another row to switch, tap outside to close.
 *     Items that have a link require a second tap to follow it —
 *     same pattern Apple's site uses for hover menus on iOS.
 *
 * Detection uses `(hover: none) and (pointer: coarse)`, which is the
 * pair that reliably identifies phones and tablets without misfiring
 * on touchscreen laptops (which have hover and a fine pointer too).
 */
(function () {
	'use strict';

	if (!window.matchMedia) return;

	var touchOnly = window.matchMedia('(hover: none) and (pointer: coarse)');

	function bindList(list) {
		// Don't double-bind if Elementor re-runs frontend init on an
		// editor re-render.
		if (list.dataset.hkHflBound === '1') return;
		list.dataset.hkHflBound = '1';

		var items = list.querySelectorAll('.hk-hfl-item');

		list.addEventListener('click', function (e) {
			// Only intercept on touch-only devices.
			if (!touchOnly.matches) return;

			var item = e.target.closest('.hk-hfl-item');
			if (!item || !list.contains(item)) return;

			var link = item.querySelector('a.hk-hfl-link');
			var alreadyOpen = item.classList.contains('is-open');

			// If this row is already open AND it has a link, let the
			// click proceed naturally (second tap = follow link).
			if (alreadyOpen && link) {
				return;
			}

			// Otherwise, intercept: toggle open state, suppress nav.
			e.preventDefault();

			// Close any other open row in this list.
			for (var i = 0; i < items.length; i++) {
				if (items[i] !== item) items[i].classList.remove('is-open');
			}
			item.classList.toggle('is-open');
		});

		// Tap outside the list closes everything (touch-only).
		document.addEventListener('click', function (e) {
			if (!touchOnly.matches) return;
			if (list.contains(e.target)) return;
			for (var i = 0; i < items.length; i++) {
				items[i].classList.remove('is-open');
			}
		});
	}

	function init() {
		var lists = document.querySelectorAll('.hk-hfl');
		for (var i = 0; i < lists.length; i++) bindList(lists[i]);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

	// Re-init when Elementor re-renders a widget in the editor preview.
	if (window.jQuery) {
		window.jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && window.elementorFrontend.hooks) {
				window.elementorFrontend.hooks.addAction(
					'frontend/element_ready/hk_hoverflex_list.default',
					function ($scope) {
						var lists = $scope[0].querySelectorAll('.hk-hfl');
						for (var i = 0; i < lists.length; i++) bindList(lists[i]);
					}
				);
			}
		});
	}
})();
