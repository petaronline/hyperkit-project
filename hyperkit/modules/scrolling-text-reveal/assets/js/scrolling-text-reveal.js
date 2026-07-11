/* HyperKit — Scrolling Text Reveal
 * --------------------------------------------------------------------------
 *
 * What this does, end-to-end:
 *
 *   1. SPLIT
 *      Take the original text and wrap each character (or word) in a
 *      <span class="hk-str-u">. Words are wrapped first regardless of mode
 *      so that the line-detection step always has a stable structure to
 *      measure. For "line" and "element" modes, the per-character wrappers
 *      are skipped — we just animate words/lines/whole element.
 *
 *   2. DETECT LINES (only when mode === 'line')
 *      After the DOM is laid out, every word's getBoundingClientRect().top
 *      is read. Words with the same top sit on the same visual line.
 *      We group them, then treat each group as one animation unit.
 *      A ResizeObserver re-runs this whenever the element's width changes,
 *      so the animation keeps working through window resize, font load,
 *      orientation flip, container shrink, etc.
 *
 *   3. ASSIGN PROGRESS RANGES
 *      Each unit gets its own [start, end] range within 0..1. With N units
 *      and a stagger offset S, unit i animates between
 *        start = i * S
 *        end   = start + (1 - (N-1) * S)
 *      That formula keeps the LAST unit finishing at exactly 1.0 regardless
 *      of stagger value. Direction (ltr/rtl/random) just changes which
 *      unit gets which i.
 *
 *   4. DRIVE PROGRESS
 *      "scroll" driver: each frame, look at the trigger element's position
 *        in the viewport, map it to 0..1 using scrollStart/scrollEnd, and
 *        write that to the element. Bidirectional — scrolling back undoes
 *        the animation. We run the readback in a single rAF loop shared by
 *        all instances on the page.
 *      "spring" driver: IntersectionObserver watches the trigger; when it
 *        enters the viewport the first time, start a tween from 0 to 1
 *        over `duration` seconds with an ease-out curve. Plays once.
 *
 *   5. INTERPOLATE
 *      For each unit, compute its local progress t (0..1) given the global
 *      progress p:
 *        t = clamp((p - unit.start) / (unit.end - unit.start), 0, 1)
 *      Then map t through:
 *        - opacity:  opacityStart → 1
 *        - filter:   blur(blurAmount * (1-t)) → blur(0)
 *        - transform: translate(tx*(1-t), ty*(1-t))
 *        - color:    multi-stop hex lerp through colors[]
 *      All four are written via a single inline style update per frame,
 *      so the browser can batch them.
 *
 *   6. REDUCED MOTION
 *      If prefers-reduced-motion is set, we snap every unit straight to its
 *      end state and skip the scroll/spring loop entirely.
 */

(function () {
  'use strict';

  if (typeof window === 'undefined' || typeof document === 'undefined') return;

  var REDUCE = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // -------------------- color helpers --------------------

  function hexToRgb(hex) {
    if (!hex) return [0, 0, 0];
    hex = String(hex).trim().replace(/^#/, '');
    if (hex.length === 3) hex = hex.replace(/(.)/g, '$1$1');
    if (hex.length !== 6) return [0, 0, 0];
    return [
      parseInt(hex.slice(0, 2), 16),
      parseInt(hex.slice(2, 4), 16),
      parseInt(hex.slice(4, 6), 16),
    ];
  }

  function lerp(a, b, t) { return a + (b - a) * t; }

  // Lerp through an array of N colors. t=0 → first, t=1 → last.
  function lerpStops(stopsRgb, t) {
    if (stopsRgb.length === 1) return stopsRgb[0];
    if (t <= 0) return stopsRgb[0];
    if (t >= 1) return stopsRgb[stopsRgb.length - 1];
    var seg = t * (stopsRgb.length - 1);
    var i = Math.floor(seg);
    var local = seg - i;
    var a = stopsRgb[i], b = stopsRgb[i + 1];
    return [lerp(a[0], b[0], local), lerp(a[1], b[1], local), lerp(a[2], b[2], local)];
  }

  function clamp01(x) { return x < 0 ? 0 : x > 1 ? 1 : x; }

  // -------------------- splitting --------------------

  // Walk the element's children, replacing each text node with words wrapped
  // in <span class="hk-str-w">. Inside each word, when char mode is on,
  // each character becomes <span class="hk-str-u">. Otherwise the word
  // itself is the unit.
  //
  // We preserve whitespace by inserting plain text-node spaces between
  // word spans (NOT inside them) — this is what lets the browser break
  // lines naturally, which is what line detection then relies on.

  function split(el, mode) {
    var raw = el.textContent || '';
    el.textContent = '';

    var perChar = (mode === 'character');
    var words = raw.split(/(\s+)/); // keep separators

    var wordSpans = [];

    for (var i = 0; i < words.length; i++) {
      var token = words[i];
      if (token === '') continue;

      if (/^\s+$/.test(token)) {
        // whitespace — insert as plain text so browser can wrap here
        el.appendChild(document.createTextNode(token));
        continue;
      }

      var w = document.createElement('span');
      w.className = 'hk-str-w';

      if (perChar) {
        for (var c = 0; c < token.length; c++) {
          var ch = document.createElement('span');
          ch.className = 'hk-str-u';
          ch.textContent = token.charAt(c);
          w.appendChild(ch);
        }
      } else {
        // word is the unit
        w.classList.add('hk-str-u');
        w.textContent = token;
      }

      el.appendChild(w);
      wordSpans.push(w);
    }

    return wordSpans;
  }

  // -------------------- line detection --------------------

  // Read every word's top offset (relative to the document, not viewport,
  // so it survives page scroll between calls) and group by Y.
  //
  // Tolerance: words on the same visual line can have offsets differing by
  // a fraction of a pixel due to subpixel rendering. 1px is plenty.
  function detectLines(wordSpans) {
    var lines = [];
    var lastTop = null;
    var current = null;

    for (var i = 0; i < wordSpans.length; i++) {
      var top = wordSpans[i].offsetTop;
      if (lastTop === null || Math.abs(top - lastTop) > 1) {
        current = [];
        lines.push(current);
        lastTop = top;
      }
      current.push(wordSpans[i]);
    }
    return lines;
  }

  // -------------------- direction / order --------------------

  function makeOrder(n, direction) {
    var idx = [];
    for (var i = 0; i < n; i++) idx.push(i);
    if (direction === 'rtl') idx.reverse();
    else if (direction === 'random') {
      // Fisher-Yates
      for (var j = idx.length - 1; j > 0; j--) {
        var r = Math.floor(Math.random() * (j + 1));
        var tmp = idx[j]; idx[j] = idx[r]; idx[r] = tmp;
      }
    }
    return idx;
  }

  // -------------------- core: one instance --------------------

  function Instance(el, cfg) {
    this.el = el;
    this.cfg = cfg;

    this.colors = (cfg.colors || ['#ccc', '#000']).map(hexToRgb);

    this.units = [];     // [{ node, start, end }]
    this.lastP = -1;     // last applied progress (avoid redundant writes)
    this.springRaf = 0;
    this.springT0 = 0;
    this.springActive = false;

    this.build();
    this.attach();
  }

  Instance.prototype.build = function () {
    var mode = this.cfg.mode;

    if (mode === 'element') {
      // Whole element animates as one unit. No splitting needed.
      this.el.classList.add('hk-str--ready');
      this.units = [{ node: this.el, start: 0, end: 1 }];
      this.applyInitial();
      return;
    }

    var wordSpans = split(this.el, mode);
    this.el.classList.add('hk-str--ready');

    if (mode === 'line') {
      // Initial line detection. Re-run on resize.
      this.wordSpans = wordSpans;
      this.computeLineUnits();
      var self = this;
      if (typeof ResizeObserver !== 'undefined') {
        this.ro = new ResizeObserver(function () {
          self.computeLineUnits();
          self.update(self.lastP < 0 ? 0 : self.lastP, true);
        });
        this.ro.observe(this.el);
      }
    } else if (mode === 'character') {
      // Char-level units; each <span.hk-str-u> inside each word.
      var chars = this.el.querySelectorAll('.hk-str-u');
      this.assignUnits(Array.prototype.slice.call(chars));
    } else {
      // Word mode: each word is a unit (the word span got hk-str-u in split()).
      this.assignUnits(wordSpans);
    }

    this.applyInitial();
  };

  Instance.prototype.computeLineUnits = function () {
    var lines = detectLines(this.wordSpans);
    // For "line" mode, each line's words share the same start/end range.
    // We don't wrap them in a new node (that would mess with native wrapping);
    // instead we just track them as a group and apply the same style to all.
    var n = lines.length;
    var order = makeOrder(n, this.cfg.direction);
    var stagger = clamp01(this.cfg.stagger || 0);
    var span = Math.max(0.001, 1 - stagger * (n - 1));

    var groups = [];
    for (var i = 0; i < n; i++) {
      var orderedIdx = order[i];
      var start = orderedIdx * stagger;
      groups.push({ nodes: lines[i], start: start, end: start + span });
    }
    this.lineGroups = groups;
    // For uniformity with assignUnits, also fill this.units with one entry
    // per word — same range as its parent line — so update() can iterate
    // a flat list. This keeps the per-frame loop branch-free.
    this.units = [];
    for (var g = 0; g < groups.length; g++) {
      var grp = groups[g];
      for (var w = 0; w < grp.nodes.length; w++) {
        this.units.push({ node: grp.nodes[w], start: grp.start, end: grp.end });
      }
    }
  };

  Instance.prototype.assignUnits = function (nodes) {
    var n = nodes.length;
    var order = makeOrder(n, this.cfg.direction);
    var stagger = clamp01(this.cfg.stagger || 0);
    var span = Math.max(0.001, 1 - stagger * (n - 1));

    this.units = [];
    for (var i = 0; i < n; i++) {
      var orderedIdx = order[i];
      var start = orderedIdx * stagger;
      this.units.push({ node: nodes[i], start: start, end: start + span });
    }
  };

  Instance.prototype.applyInitial = function () {
    if (REDUCE) {
      this.update(1, true); // snap to end state
      return;
    }
    this.update(0, true);
  };

  // Apply a single global progress value (0..1) to all units.
  // `force` bypasses the cache (used after a re-layout).
  Instance.prototype.update = function (p, force) {
    p = clamp01(p);
    if (!force && Math.abs(p - this.lastP) < 0.0005) return;
    this.lastP = p;

    var u = this.units;
    var blurMax = this.cfg.effectBlur ? (this.cfg.blurAmount || 0) : 0;
    var ty = this.cfg.effectMove ? (this.cfg.translateY || 0) : 0;
    var tx = this.cfg.effectMove ? (this.cfg.translateX || 0) : 0;
    var opStart = this.cfg.opacityStart != null ? this.cfg.opacityStart : 0;
    var colors = this.colors;

    for (var i = 0; i < u.length; i++) {
      var unit = u[i];
      var range = unit.end - unit.start;
      var t = range > 0 ? (p - unit.start) / range : (p >= unit.start ? 1 : 0);
      t = clamp01(t);

      var inv = 1 - t;
      var op  = opStart + (1 - opStart) * t;
      var col = lerpStops(colors, t);

      var s = unit.node.style;
      s.opacity = op;
      s.color = 'rgb(' + (col[0] | 0) + ',' + (col[1] | 0) + ',' + (col[2] | 0) + ')';

      if (blurMax > 0) {
        s.filter = 'blur(' + (blurMax * inv).toFixed(2) + 'px)';
      }

      if (tx !== 0 || ty !== 0) {
        s.transform = 'translate3d(' + (tx * inv).toFixed(2) + 'px,' + (ty * inv).toFixed(2) + 'px,0)';
        // Inline elements can't transform — promote on first touch.
        if (!unit.node._hkInline) {
          unit.node.style.display = 'inline-block';
          unit.node._hkInline = true;
        }
      }
    }
  };

  // -------------------- progress sources --------------------

  // Resolve the trigger element. Falls back to the text element itself.
  Instance.prototype.resolveTrigger = function () {
    var sel = (this.cfg.triggerSel || '').trim();
    if (sel) {
      try {
        var found = document.querySelector(sel);
        if (found) return found;
      } catch (_) { /* invalid selector — fall through */ }
    }
    return this.el;
  };

  Instance.prototype.attach = function () {
    if (REDUCE) return;
    if (this.cfg.driver === 'spring') this.attachSpring();
    else this.attachScroll();
  };

  // Scroll-progress driver: shared rAF loop (see loop() below) calls
  // tickScroll() each frame.
  Instance.prototype.tickScroll = function () {
    var trig = this.resolveTrigger();
    var rect = trig.getBoundingClientRect();
    var vh = window.innerHeight || document.documentElement.clientHeight;

    // 0 → element bottom hits viewport bottom
    // 1 → element top hits viewport top
    // Map rect.top: vh → 0, 0 → 1, then clamp.
    // Then remap by user's scrollStart/scrollEnd to allow tightening the window.
    var raw = (vh - rect.top) / (vh + rect.height);
    raw = clamp01(raw);

    var s = this.cfg.scrollStart || 0;
    var e = this.cfg.scrollEnd != null ? this.cfg.scrollEnd : 1;
    if (e <= s) e = s + 0.001;
    var p = (raw - s) / (e - s);

    this.update(p);
  };

  Instance.prototype.attachScroll = function () {
    Loop.add(this);
  };

  Instance.prototype.attachSpring = function () {
    var self = this;
    var trig = this.resolveTrigger();
    var io = new IntersectionObserver(function (entries) {
      for (var i = 0; i < entries.length; i++) {
        if (entries[i].isIntersecting) {
          self.startSpring();
          io.disconnect();
          return;
        }
      }
    }, { rootMargin: '0px 0px -10% 0px' });
    io.observe(trig);
  };

  Instance.prototype.startSpring = function () {
    if (this.springActive) return;
    this.springActive = true;
    var self = this;
    var dur = (this.cfg.duration || 1.2) * 1000;
    this.springT0 = performance.now();
    function step(now) {
      var t = (now - self.springT0) / dur;
      if (t >= 1) { self.update(1, true); self.springActive = false; return; }
      // ease-out cubic
      var eased = 1 - Math.pow(1 - t, 3);
      self.update(eased);
      self.springRaf = requestAnimationFrame(step);
    }
    self.springRaf = requestAnimationFrame(step);
  };

  // -------------------- shared rAF loop --------------------

  // One animation frame loop services every scroll-driven instance on the
  // page. Cheaper than each instance running its own rAF, and stays sync'd.
  var Loop = {
    instances: [],
    running: false,
    add: function (inst) {
      this.instances.push(inst);
      if (!this.running) this.start();
    },
    start: function () {
      this.running = true;
      var self = this;
      function frame() {
        for (var i = 0; i < self.instances.length; i++) {
          self.instances[i].tickScroll();
        }
        requestAnimationFrame(frame);
      }
      requestAnimationFrame(frame);
    }
  };

  // -------------------- discovery --------------------

  function mount(el) {
    if (el.dataset.hkStrInit) return;
    el.dataset.hkStrInit = '1';
    var cfg;
    try { cfg = JSON.parse(el.getAttribute('data-hk-str') || '{}'); }
    catch (e) { return; }
    new Instance(el, cfg);
  }

  function scanAll() {
    var els = document.querySelectorAll('[data-hk-str]');
    for (var i = 0; i < els.length; i++) mount(els[i]);
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scanAll);
  } else {
    scanAll();
  }

  // Catch dynamically added widgets (Elementor preview, popups, etc).
  if (typeof MutationObserver !== 'undefined') {
    var pending = false;
    new MutationObserver(function () {
      if (pending) return;
      pending = true;
      requestAnimationFrame(function () { pending = false; scanAll(); });
    }).observe(document.body, { childList: true, subtree: true });
  }

  // Re-run on Elementor frontend element ready.
  if (window.elementorFrontend && window.elementorFrontend.hooks) {
    window.elementorFrontend.hooks.addAction(
      'frontend/element_ready/hk_scrolling_text_reveal.default',
      scanAll
    );
  }
})();
