/**
 * HyperKit Marquee Wall.
 *
 * Computes animation-duration for each track's strip from a
 * "pixels per second" speed value stored on the track as
 * `data-hk-mw-pps`. Because the strip contains 2x the items
 * back-to-back and the animation translates 0 → -50%, one full
 * loop covers exactly the height of the original (single-copy)
 * item list. So:
 *
 *   duration_seconds = (strip_total_height_px / 2) / pixels_per_second
 *
 * Without this, all tracks would animate over the same number of
 * seconds regardless of how many items they have — a 3-item track
 * would crawl and a 20-item track would race.
 *
 * Re-render handling
 * ------------------
 * Elementor swaps widget HTML in-place when the user edits the page.
 * That means our one-time DOMContentLoaded scan misses any widget
 * rendered after first paint. We hook three ways:
 *
 *   1. DOMContentLoaded / load — initial page render.
 *   2. Elementor's `frontend/element_ready/hk_marquee_wall.default`
 *      hook — fires every time Elementor mounts or remounts a widget
 *      of this type (editor preview, popups, AJAX templates).
 *   3. MutationObserver fallback — catches any other case where the
 *      DOM changes underneath us (other plugins, lazy-load swaps).
 */
(function () {
	'use strict';

	function applyToTrack(track) {
		var pps = parseFloat(track.getAttribute('data-hk-mw-pps'));
		if (!pps || pps <= 0) return;
		var strip = track.querySelector('.hk-mw-strip');
		if (!strip) return;

		var totalH = strip.scrollHeight;
		if (!totalH) {
			// Layout not ready yet — retry next frame.
			requestAnimationFrame(function () { applyToTrack(track); });
			return;
		}
		var singleCopyH = totalH / 2;
		var seconds = singleCopyH / pps;
		seconds = Math.max(2, Math.min(600, seconds));
		strip.style.animationDuration = seconds.toFixed(2) + 's';

		// Re-apply once any pending images decode. scrollHeight grows
		// as images contribute their natural dimensions, so the first
		// measurement before decode is often too short.
		strip.querySelectorAll('img').forEach(function (img) {
			if (!img.complete) {
				img.addEventListener('load', function () {
					applyToTrack(track);
				}, { once: true });
			}
		});
	}

	function applyToScope(scope) {
		var root = scope || document;
		var tracks = root.querySelectorAll
			? root.querySelectorAll('.hk-mw-track')
			: [];
		tracks.forEach(applyToTrack);
	}

	// --- Initial pass on every full page load ---
	function init() {
		applyToScope(document);

		// Re-apply on resize — strip width changes can change item
		// heights (e.g. items using aspect-ratio).
		var resizeT;
		window.addEventListener('resize', function () {
			clearTimeout(resizeT);
			resizeT = setTimeout(function () { applyToScope(document); }, 150);
		});

		// MutationObserver: watch for added/removed .hk-mw-track or
		// items inside existing strips. Fires when Elementor or any
		// other tool swaps content.
		if (typeof MutationObserver !== 'undefined') {
			var debounce;
			var observer = new MutationObserver(function (mutations) {
				var touched = new Set();
				mutations.forEach(function (m) {
					var target = m.target;
					// Walk up to find the track this mutation belongs to.
					while (target && target.nodeType === 1) {
						if (target.classList && target.classList.contains('hk-mw-track')) {
							touched.add(target);
							break;
						}
						target = target.parentNode;
					}
					// Also catch added nodes that ARE tracks.
					m.addedNodes && m.addedNodes.forEach(function (n) {
						if (n.nodeType !== 1) return;
						if (n.classList && n.classList.contains('hk-mw-track')) {
							touched.add(n);
						} else if (n.querySelectorAll) {
							n.querySelectorAll('.hk-mw-track').forEach(function (t) {
								touched.add(t);
							});
						}
					});
				});
				if (!touched.size) return;
				clearTimeout(debounce);
				debounce = setTimeout(function () {
					touched.forEach(applyToTrack);
				}, 50);
			});
			observer.observe(document.body, {
				childList: true,
				subtree: true,
				characterData: false,
			});
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
	window.addEventListener('load', function () { applyToScope(document); });

	// --- Elementor frontend hook ---
	// Fires every time Elementor mounts or remounts a widget of this
	// type — including editor preview redraws when the user edits the
	// repeater. This is the most reliable way to catch re-renders.
	if (typeof jQuery !== 'undefined') {
		jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && elementorFrontend.hooks) {
				elementorFrontend.hooks.addAction(
					'frontend/element_ready/hk_marquee_wall.default',
					function ($scope) {
						applyToScope($scope[0]);
					}
				);
			}
		});
	}
})();
