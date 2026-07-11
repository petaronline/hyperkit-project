// HyperKit Grain Gradient — frontend mounter.
//
// Loaded as type="module" (the PHP module adds the type attribute via a
// script_loader_tag filter). Imports React, ReactDOM, and the GrainGradient
// component from esm.sh. On page load — and again whenever Elementor
// re-renders a widget in the editor — scans for [data-hk-gg] elements and
// mounts a GrainGradient into each one.
//
// Background mode quirk: paper-shaders renders into a canvas inside its host
// div, but for "section background" mode that host needs to physically live
// inside the parent Elementor section, not inside this widget's own
// container. Otherwise it's just a canvas in a small box. So in background
// mode we *move* the .hk-gg-host node up the DOM into the section, mark the
// section as a positioning context, and lift sibling widgets above it.

import React from 'https://esm.sh/react@19.0.0';
import { createRoot } from 'https://esm.sh/react-dom@19.0.0/client';
import { GrainGradient } from 'https://esm.sh/@paper-design/shaders-react@0.0.76?deps=react@19.0.0,react-dom@19.0.0';

const INIT_FLAG = 'hkGgInit';

function findSection(el) {
  // Walk up to the OUTER Elementor section/container so the gradient
  // covers the full viewport width. The order matters: top-section first
  // (legacy sections), then e-parent (modern containers marked as parents
  // by Elementor), then their inner equivalents as fallback.
  return (
    el.closest('.elementor-top-section') ||
    el.closest('.e-con.e-parent')        ||
    el.closest('.elementor-section')     ||
    el.closest('.e-con')                 ||
    el.parentElement
  );
}

function liftSiblings(section, exceptNode) {
  Array.from(section.children).forEach((child) => {
    if (child === exceptNode) return;
    const cs = getComputedStyle(child);
    if (cs.position === 'static') child.style.position = 'relative';
    if (!child.style.zIndex) child.style.zIndex = '1';
  });
}

function mount(wrap) {
  if (wrap.dataset[INIT_FLAG]) return;
  wrap.dataset[INIT_FLAG] = '1';

  let cfg;
  try {
    cfg = JSON.parse(wrap.getAttribute('data-hk-gg') || '{}');
  } catch (err) {
    console.warn('[HK Grain Gradient] invalid config JSON', err);
    return;
  }

  const host = wrap.querySelector('.hk-gg-host');
  if (!host) return;

  if (cfg.displayMode === 'background') {
    const section = findSection(wrap);
    if (section) {
      const cs = getComputedStyle(section);
      if (cs.position === 'static') section.style.position = 'relative';
      section.style.overflow = 'hidden';

      host.classList.add('hk-gg-host--background');
      host.style.zIndex = String(cfg.zIndex ?? 0);

      // Move host out of this widget's wrap and into the section itself.
      section.insertBefore(host, section.firstChild);

      // Make sure siblings (other widgets) sit above the gradient.
      liftSiblings(section, host);
    }
  }

  const root = createRoot(host);
  root.render(
    React.createElement(GrainGradient, {
      colors:        cfg.colors,
      colorBack:     cfg.colorBack,
      softness:      cfg.softness,
      intensity:     cfg.intensity,
      noise:         cfg.noise,
      shape:         cfg.shape,
      speed:         cfg.speed,
      scale:         cfg.scale,
      rotation:      cfg.rotation,
      offsetX:       cfg.offsetX,
      offsetY:       cfg.offsetY,
      minPixelRatio: cfg.pixelDensity,
      style:         { width: '100%', height: '100%' },
    })
  );
}

function scan() {
  document.querySelectorAll('[data-hk-gg]').forEach(mount);
}

// Initial mount. Safari specifically can paint a black canvas on first
// load because paper-shaders queries the host element's size to create
// its WebGL context, and on first-paint that size can still be 0 — the
// section's flex/grid layout hasn't settled. Pushing the scan to the
// next animation frame (or two) lets layout finish first.
function deferredScan() {
  requestAnimationFrame(() => {
    requestAnimationFrame(scan);
  });
}

if (document.readyState === 'loading') {
  document.addEventListener('DOMContentLoaded', deferredScan);
} else {
  deferredScan();
}

// Re-scan on `load` too — by then images, fonts, and any other assets
// that might have pushed layout around are settled, and any [data-hk-gg]
// that was added after DOMContentLoaded (Elementor lazy templates, popups)
// will be picked up. Existing mounts are idempotent via the INIT_FLAG.
window.addEventListener('load', scan);

// Catch dynamically-inserted markers (Elementor preview re-renders, lazy
// templates, popups). Throttled so we don't spam during big DOM updates.
let scanScheduled = false;
const scheduleScan = () => {
  if (scanScheduled) return;
  scanScheduled = true;
  requestAnimationFrame(() => {
    scanScheduled = false;
    scan();
  });
};

new MutationObserver(scheduleScan).observe(
  document.body,
  { childList: true, subtree: true }
);

// Elementor frontend hook for the editor preview lifecycle. When a user
// edits the widget, Elementor swaps the DOM node — the new node won't have
// the init flag, so this just scans again to pick it up.
if (window.elementorFrontend && window.elementorFrontend.hooks) {
  window.elementorFrontend.hooks.addAction(
    'frontend/element_ready/hk_grain_gradient.default',
    scan
  );
}
