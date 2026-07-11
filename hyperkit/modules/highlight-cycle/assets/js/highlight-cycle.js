/**
 * HyperKit Highlight Cycle.
 *
 * Two modes:
 *   - cycle  : infinite loop through words[] with bar wipe
 *   - reveal : one-shot animation when the heading scrolls into view
 *
 * Animation model
 * ---------------
 * Each transition is a three-phase loop:
 *
 *   COVER  (duration = transition)
 *     Bar scale grows 0 → 1 from the entry side. Word A still
 *     visible underneath, but covered.
 *
 *   (Instant swap, at the moment bar fully covers the word)
 *     - Text content swaps to word B
 *     - Container width animates to word B's width (CSS transition)
 *     - Bar color swaps to word B's color
 *     - transform-origin flips to the exit side (so the bar can
 *       now shrink AWAY from itself in the same visual direction)
 *
 *   REVEAL  (duration = transition)
 *     Bar scale shrinks 1 → 0 toward the exit side. Word B is now
 *     visible.
 *
 *   HOLD   (cycle mode only, duration = hold)
 *     Bar parked at scale 0 on exit side. transform-origin resets
 *     to entry side (invisible since scale is 0). Wait, then repeat.
 *
 * Width measurement
 * -----------------
 * To animate the container's width smoothly between words, we
 * measure each word's natural width via a hidden probe element that
 * inherits the same typography. The probe gets the word, we read its
 * width, then we set the visible container's width inline.
 *
 * Easing
 * ------
 * cubic-bezier(0.7, 0, 0.3, 1) — close match to GSAP's power3.inOut.
 * Cover phase uses ease-in (accelerating into the cover), reveal
 * uses ease-out (decelerating into rest). Simpler: same ease both
 * directions, the visual difference is subtle.
 */
(function () {
	'use strict';

	var EASING = 'cubic-bezier(0.7, 0, 0.3, 1)';

	function rAFTransition(el, prop, fromVal, toVal, durationMs, easing, onDone) {
		// Animate a single transform property via CSS transition.
		// We apply transition + the target value on the next frame so
		// the browser actually animates between fromVal and toVal.
		el.style.transition = 'none';
		el.style[prop]      = fromVal;
		// Force reflow so the "from" is committed before we set
		// transition + target.
		// eslint-disable-next-line no-unused-expressions
		el.offsetWidth;
		el.style.transition = prop + ' ' + durationMs + 'ms ' + easing;
		el.style[prop]      = toVal;

		var fired = false;
		var fire = function () {
			if (fired) return;
			fired = true;
			el.removeEventListener('transitionend', handler);
			el.style.transition = 'none';
			if (typeof onDone === 'function') onDone();
		};
		var handler = function (e) {
			if (e.propertyName !== prop) return;
			fire();
		};
		el.addEventListener('transitionend', handler);
		// Safety timeout in case transitionend doesn't fire (tab in
		// background, display:none ancestor, etc.).
		setTimeout(fire, durationMs + 60);
	}

	function measureWidth(probe, text) {
		probe.textContent = text;
		return probe.getBoundingClientRect().width;
	}

	function buildProbe(wordEl) {
		// Off-screen element that inherits exact font properties from
		// the visible word, so getBoundingClientRect().width matches
		// what the word would render at.
		var probe = document.createElement('span');
		probe.setAttribute('aria-hidden', 'true');
		probe.style.cssText = [
			'position:absolute',
			'left:-99999px',
			'top:-99999px',
			'white-space:nowrap',
			'visibility:hidden',
			'pointer-events:none',
		].join(';');
		// Insert as a sibling so it inherits the parent's typography.
		wordEl.parentNode.appendChild(probe);
		return probe;
	}

	/**
	 * Each "axis" is which transform property we animate (scaleX or
	 * scaleY) plus where the entry and exit sides are (transform
	 * origin keywords). One per direction.
	 */
	var AXIS = {
		right: { prop: 'transform', scale: 'scaleX', entry: 'left center',   exit: 'right center' },
		left:  { prop: 'transform', scale: 'scaleX', entry: 'right center',  exit: 'left center'  },
		down:  { prop: 'transform', scale: 'scaleY', entry: 'top center',    exit: 'bottom center' },
		up:    { prop: 'transform', scale: 'scaleY', entry: 'bottom center', exit: 'top center'    },
	};

	/* ==================================================================
	 * REVEAL CONTROLLER — per-line wipe with stagger
	 *
	 * Measures the rendered .hk-hc__text element line-by-line at
	 * runtime using Range.getClientRects(). Groups rects by Y position
	 * to form visible lines. For each line, injects a bar element
	 * sized to that line's bounding rect, positioned absolutely
	 * within the heading.
	 *
	 * Re-measure triggers:
	 *   - on first IntersectionObserver entry (start)
	 *   - on window resize (debounced)
	 *   - on document.fonts.ready (font load can change wrap points)
	 * ================================================================== */
	function revealController(root, cfg) {
		var axis = AXIS[cfg.direction] || AXIS.right;
		var textEl = root.querySelector('.hk-hc__text');
		var barsEl = root.querySelector('.hk-hc__bars');
		if (!textEl || !barsEl) return;

		var played = false;
		var bars   = [];

		function buildLineBars() {
			// Clear any previously injected bars.
			bars.forEach(function (b) { if (b.parentNode) b.parentNode.removeChild(b); });
			bars = [];

			var rects = collectLineRects(textEl);
			if (!rects.length) return;

			var rootRect = root.getBoundingClientRect();

			// Compute breathing-room in pixels from the heading's
			// current font-size, mirroring the cycle bar's
			// `--hk-hc-bar-py` default of 0.05em.
			var fontSizePx = parseFloat(getComputedStyle(root).fontSize) || 16;
			var padY       = fontSizePx * 0.05;

			rects.forEach(function (r) {
				var bar = document.createElement('span');
				bar.className = 'hk-hc__bar hk-hc__bar--line';
				bar.setAttribute('aria-hidden', 'true');
				bar.style.position       = 'absolute';
				bar.style.left           = (r.left   - rootRect.left) + 'px';
				bar.style.top            = (r.top    - rootRect.top - padY)  + 'px';
				bar.style.width          = r.width  + 'px';
				bar.style.height         = (r.height + (padY * 2)) + 'px';
				bar.style.pointerEvents  = 'none';
				bar.style.zIndex         = '2';
				bar.style.transformOrigin = axis.entry;
				bar.style.transform       = axis.scale + '(0)';
				bar.style.willChange      = 'transform';
				bar.style.boxSizing       = 'content-box';
				barsEl.appendChild(bar);
				bars.push(bar);
			});
		}

		function play() {
			if (played) return;
			played = true;
			// Stagger bars: each line's animation starts after the
			// previous by `lineStagger` ms.
			bars.forEach(function (bar, idx) {
				var delay = idx * (cfg.lineStagger || 0);
				setTimeout(function () {
					runOnePass(bar, axis, cfg.transition);
				}, delay);
			});
		}

		// Re-measure & redraw bars (if not yet played) when the window
		// resizes. If already played, we just reposition them in their
		// final hidden state — the user has already seen the reveal.
		var resizeT;
		window.addEventListener('resize', function () {
			clearTimeout(resizeT);
			resizeT = setTimeout(function () {
				if (!played) {
					buildLineBars();
				}
				// If already played, we leave the bars where they were
				// — they're at scale 0 (invisible) on the exit side.
				// Rebuilding mid-play or after would either skip the
				// effect or replay it; both are worse than no-op.
			}, 120);
		});

		// Re-measure when fonts finish loading (line breaks can shift).
		if (document.fonts && document.fonts.ready) {
			document.fonts.ready.then(function () {
				if (!played) buildLineBars();
			});
		}

		// Reduced motion: don't show bars at all.
		var pmm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
		if (pmm && pmm.matches) {
			return;
		}

		buildLineBars();

		// IntersectionObserver gates the first play.
		if (typeof IntersectionObserver === 'undefined') {
			setTimeout(play, cfg.revealDelay || 0);
			return;
		}
		var io = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					setTimeout(play, cfg.revealDelay || 0);
					io.disconnect();
				}
			});
		}, { threshold: 0.2 });
		io.observe(root);

		root._hkHcStop = function () { /* nothing time-based to stop */ };
	}

	/**
	 * One animation pass on a single bar: scale 0 → 1 from entry side,
	 * then flip transform-origin to exit side and scale 1 → 0.
	 */
	function runOnePass(bar, axis, transition) {
		var easing = 'cubic-bezier(0.7, 0, 0.3, 1)';
		bar.style.transformOrigin = axis.entry;
		bar.style.transform       = axis.scale + '(0)';
		// eslint-disable-next-line no-unused-expressions
		bar.offsetWidth;
		bar.style.transition = 'transform ' + transition + 'ms ' + easing;
		bar.style.transform  = axis.scale + '(1)';

		setTimeout(function () {
			bar.style.transition      = 'none';
			bar.style.transformOrigin = axis.exit;
			bar.style.transform       = axis.scale + '(1)';
			// eslint-disable-next-line no-unused-expressions
			bar.offsetWidth;
			bar.style.transition = 'transform ' + transition + 'ms ' + easing;
			bar.style.transform  = axis.scale + '(0)';
		}, transition + 20);
	}

	/**
	 * Collect one rect per visible line of text inside `el`.
	 *
	 * Walks all text nodes inside the element, calls
	 * Range.getClientRects() on each, then groups the resulting rects
	 * by Y position (rects on the same Y belong to the same visual
	 * line — useful when the text contains <br> tags or inline
	 * elements that split text nodes).
	 *
	 * Returns rects in document order (top-to-bottom).
	 */
	function collectLineRects(el) {
		var range = document.createRange();
		var walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT, null, false);
		var rawRects = [];
		var node;
		while ((node = walker.nextNode())) {
			if (!node.nodeValue || !node.nodeValue.trim()) continue;
			range.selectNodeContents(node);
			var list = range.getClientRects();
			for (var i = 0; i < list.length; i++) {
				var r = list[i];
				if (r.width < 1 || r.height < 1) continue;
				rawRects.push(r);
			}
		}
		// Group by Y (rounded to nearest pixel) so rects on the same
		// visual line are merged. Take min(left), max(right), min(top),
		// max(bottom) for each group.
		var groups = {};
		var keys   = [];
		rawRects.forEach(function (r) {
			var key = Math.round(r.top);
			if (!groups[key]) {
				groups[key] = { left: r.left, right: r.right, top: r.top, bottom: r.bottom };
				keys.push(key);
			} else {
				var g = groups[key];
				if (r.left   < g.left)   g.left   = r.left;
				if (r.right  > g.right)  g.right  = r.right;
				if (r.top    < g.top)    g.top    = r.top;
				if (r.bottom > g.bottom) g.bottom = r.bottom;
			}
		});
		keys.sort(function (a, b) { return a - b; });
		return keys.map(function (k) {
			var g = groups[k];
			return {
				left:   g.left,
				top:    g.top,
				width:  g.right  - g.left,
				height: g.bottom - g.top,
			};
		});
	}

	function controller(root) {
		if (root._hkHcInited) return;
		root._hkHcInited = true;

		var cfg;
		try {
			cfg = JSON.parse(root.getAttribute('data-hk-hc') || '{}');
		} catch (e) { return; }
		if (!cfg) return;

		if (cfg.mode === 'reveal') {
			revealController(root, cfg);
			return;
		}

		// ----- Cycle mode -----
		if (!cfg.words || !cfg.words.length) return;

		var word     = root.querySelector('.hk-hc__word');
		var bar      = root.querySelector('.hk-hc__bar');
		var cycleEl  = root.querySelector('.hk-hc__cycle');
		if (!word || !bar || !cycleEl) return;

		var axis = AXIS[cfg.direction] || AXIS.right;
		var i    = 0;
		var stopped = false;
		var paused  = false;
		// Probe is only used by cycle mode for width measurement.
		var probe   = (cfg.mode === 'cycle') ? buildProbe(word) : null;

		// Set initial container width to the first word's measured
		// width so the first transition has a starting point. Also
		// sync the CSS width-transition duration to the configured
		// transition time, so the container's width animation
		// finishes at exactly the moment the bar's cover completes.
		// Only called in cycle mode.
		function syncInitialWidth() {
			if (!cycleEl || !probe) return;
			var w = measureWidth(probe, cfg.words[0].word);
			cycleEl.style.setProperty('--hk-hc-width-dur', cfg.transition + 'ms');
			cycleEl.style.width = w + 'px';
		}

		// Bar transform helpers, abstracted per axis.
		function setBarHidden(side) {
			bar.style.transition      = 'none';
			bar.style.transformOrigin = (side === 'exit') ? axis.exit : axis.entry;
			bar.style.transform       = axis.scale + '(0)';
		}

		function setBarCovered() {
			bar.style.transition      = 'none';
			bar.style.transformOrigin = axis.entry;
			bar.style.transform       = axis.scale + '(1)';
		}

		function applyBarColor(color) {
			if (color && color !== '') {
				bar.style.setProperty('--hk-hc-bar', color);
			} else {
				bar.style.removeProperty('--hk-hc-bar');
			}
		}

		function runCover(onDone) {
			// Bar: scale 0 → 1 from entry side.
			bar.style.transformOrigin = axis.entry;
			rAFTransition(
				bar, 'transform',
				axis.scale + '(0)', axis.scale + '(1)',
				cfg.transition, EASING,
				onDone
			);
		}

		function runReveal(onDone) {
			// Bar: scale 1 → 0 toward exit side. We need to flip
			// transform-origin to the exit before animating.
			bar.style.transition      = 'none';
			bar.style.transformOrigin = axis.exit;
			bar.style.transform       = axis.scale + '(1)';
			// Force reflow.
			// eslint-disable-next-line no-unused-expressions
			bar.offsetWidth;
			rAFTransition(
				bar, 'transform',
				axis.scale + '(1)', axis.scale + '(0)',
				cfg.transition, EASING,
				onDone
			);
		}

		function swapTextAndColor(toIndex) {
			// Mid-cover swap: text + bar color only. Width was already
			// set at the start of the cover phase so it grows in sync
			// with the bar wipe, finishing at full coverage. The new
			// word is now sitting under the fully-covering bar.
			var w = cfg.words[toIndex];
			word.textContent = w.word;
			applyBarColor(w.color);
		}

		function setNextWidth(toIndex) {
			// Trigger the container width animation. Called at the
			// START of cover so width and bar wipe finish together.
			var w = cfg.words[toIndex];
			var px = measureWidth(probe, w.word);
			cycleEl.style.width = px + 'px';
		}

		function cycleStep() {
			if (stopped) return;
			if (paused) {
				// Re-check shortly.
				setTimeout(cycleStep, 100);
				return;
			}

			var nextIndex = (i + 1) % cfg.words.length;

			// Start cover AND width-grow in parallel.
			setNextWidth(nextIndex);
			runCover(function () {
				if (stopped) return;
				// Bar fully covers. Swap text + bar color (instant,
				// invisible because covered).
				swapTextAndColor(nextIndex);
				runReveal(function () {
					if (stopped) return;
					i = nextIndex;
					setBarHidden('entry');
					if (cfg.mode === 'cycle') {
						setTimeout(cycleStep, cfg.hold);
					}
				});
			});
		}

		function start() {
			syncInitialWidth();
			setBarHidden('entry');
			// Cycle mode only — reveal mode is handled by revealController.
			setTimeout(cycleStep, cfg.hold);
		}

		// Hover handlers.
		if (cfg.pauseHover) {
			root.addEventListener('mouseenter', function () { paused = true; });
			root.addEventListener('mouseleave', function () { paused = false; });
		}

		// Cleanup hook on element removal (best-effort; Elementor
		// may re-render).
		root._hkHcStop = function () { stopped = true; };

		// Honor prefers-reduced-motion: bail out, leave first word
		// statically visible.
		var pmm = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)');
		if (pmm && pmm.matches) {
			syncInitialWidth();
			return;
		}

		// Gate the start on IntersectionObserver so off-screen widgets
		// don't burn CPU.
		if (typeof IntersectionObserver === 'undefined') {
			start();
			return;
		}

		var observer = new IntersectionObserver(function (entries) {
			entries.forEach(function (entry) {
				if (entry.isIntersecting) {
					start();
					observer.disconnect();
				}
			});
		}, { threshold: 0.2 });
		observer.observe(root);
	}

	function initAll(scope) {
		var root = scope || document;
		var nodes = root.querySelectorAll ? root.querySelectorAll('.hk-hc[data-hk-hc]') : [];
		nodes.forEach(controller);
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', function () { initAll(document); });
	} else {
		initAll(document);
	}

	// Elementor editor re-renders.
	if (typeof jQuery !== 'undefined') {
		jQuery(window).on('elementor/frontend/init', function () {
			if (window.elementorFrontend && elementorFrontend.hooks) {
				elementorFrontend.hooks.addAction(
					'frontend/element_ready/hk_highlight_cycle.default',
					function ($scope) {
						// Stop any previous instance on this element
						// (Elementor swaps the entire HTML so this is
						// belt-and-suspenders).
						var prev = $scope[0].querySelector('.hk-hc[data-hk-hc]');
						if (prev && prev._hkHcStop) prev._hkHcStop();
						initAll($scope[0]);
					}
				);
			}
		});
	}
})();
