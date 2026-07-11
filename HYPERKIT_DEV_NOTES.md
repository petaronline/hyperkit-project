# HyperKit — Developer Handoff Notes

This is the full source of **HyperKit**, an umbrella WordPress plugin by The Hyper
Studio: one plugin with multiple toggleable Elementor widget modules. The zip
(`hyperkit.zip`) is both installable on WordPress *and* the working source —
nothing is compiled or minified.

**Current version: 1.14.4** (14 modules)

---

## To continue development in a new Claude session

1. Upload `hyperkit.zip` to the new session.
2. Tell Claude: working dir is `/home/claude/hyperkit/`, restore it with:
   ```
   cd /home/claude && cp /mnt/user-data/uploads/hyperkit.zip ./src.zip && unzip -q ./src.zip && rm src.zip
   ```
   (path may be `/mnt/user-data/uploads/` for an uploaded file)
3. Build command (produces the shippable zip):
   ```
   cd /home/claude && rm -f /mnt/user-data/outputs/hyperkit.zip && zip -rq /mnt/user-data/outputs/hyperkit.zip hyperkit/ -x "*.DS_Store"
   ```
4. Lint before shipping: `php -l <file>` (install via `apt-get install -qq php-cli`)
   and `node -c <file.js>`.

---

## Architecture

- `hyperkit.php` — bootstrap, `HYPERKIT_VERSION` constant
- `includes/class-hyperkit.php` — singleton loader
- `includes/class-hk-modules.php` — module loader; reads module.php header fields
- `includes/class-hk-settings.php` — admin pages, module cards (icons at stroke-width 1)
- `includes/class-hk-icons.php` — central Tabler/Lucide-style SVG icon library
- `includes/class-hk-editor-icons.php` — Elementor panel widget icons (stroke 1.75)
- `includes/class-hk-assets.php` — shared Swiper handles (`HANDLE_SWIPER_JS/CSS`)
- `includes/abstract-hk-module.php`, `abstract-hk-widget.php` — base classes
- `modules/<slug>/` — each module: `module.php` (bootstrap) + `widget.php` + `assets/`

## Conventions

- Module class: `HK_Module_{PascalSlug}`, explicit `return 'HK_Module_X';` at end of module.php
- Widget class: `HK_{Name}_Widget`, `get_name()` returns `hk_{snake}`
- Widget base: `extends HK_Widget_Base`
- CSS custom props namespaced `--hk-{module}-*`
- Module header needs an `Icon:` line referencing an HK_Icons slug
- Two carousel modules (slider, lifted-carousel) depend on shared Swiper 11 via
  `HK_Assets::HANDLE_SWIPER_*` — never load a second Swiper copy
- Bump plugin version (both the header `Version:` and `HYPERKIT_VERSION` define)
  AND the module's own `Version:` on every change
- Icons: Tabler/Lucide style only (both MIT). Never Font Awesome.
- ALWAYS verify the final zip's contents (version numbers, edits) before shipping.

## Modules (14)

archive-timeline, content-reveal, grain-gradient, highlight-cycle, hoverflex-list,
icon-box, lifted-carousel, lineup, logo-carousel, marquee-wall, post-grid,
scrolling-text-reveal, slider, team-carousel

## Recently built (Echo / Framer-inspired)

- **highlight-cycle** — cycling word w/ wipe bar (cycle mode) + per-line scroll
  reveal (reveal mode, JS line-rect detection via Range.getClientRects)
- **slider** — Echo-style edge-peek card carousel
- **lifted-carousel** — centered active card lifts + reveals content beneath;
  on-card CTA (pill/arrow) wrapped in `.hk-lc__media-wrap` positioning context;
  loop-fix flicker handled via delayed opacity fade-out
