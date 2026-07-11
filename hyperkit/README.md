# HyperKit

An umbrella Elementor plugin by [The Hyper Studio](https://thehyperstudio.us/) that bundles widgets and tools into one toggleable, extensible system. Modeled on the Unlimited Elements pattern: install once, then enable/disable individual modules from a single settings page. New modules can be added without code by uploading a `.zip`.

---

## Installation

1. Upload the `hyperkit/` folder to `/wp-content/plugins/` (or zip it and upload via **Plugins → Add New → Upload Plugin**).
2. Activate **HyperKit** under **Plugins**.
3. Visit **HyperKit → Modules** in the admin sidebar to enable the modules you want.

> **Requires:** WordPress 5.6+, PHP 7.0+, Elementor 3.0+.

---

## Migrating from the standalone plugins

If you already have the standalone **HyperStudio Team Member Carousel** or **Archive Timeline Elementor** plugins installed, follow this order so existing pages don't break:

1. Install and activate HyperKit.
2. Visit **HyperKit → Modules** and confirm both built-in modules are enabled.
3. Open one page that uses each widget and verify it renders correctly.
4. **Deactivate** the old standalone plugins (don't delete them yet).
5. Test all pages once more.
6. When everything looks good, delete the old standalone plugins.

Backward compatibility is preserved by design — widget names, control keys, the `hs_team_member` CPT, the `_hstc_` meta keys, and the `.hstc-card` / `.archive-timeline` CSS classes are all the same as in the standalone versions, so existing Elementor pages render unchanged.

> ⚠️ Do **not** run HyperKit alongside the old standalone plugins long-term. Both would try to register the same Elementor widget and CPT, which causes conflicts.

---

## How modules work

A module is a self-contained folder with a `module.php` header file and a class extending `HK_Module`. Modules live in one of two places:

| Type | Location | Notes |
|------|----------|-------|
| **Built-in** | `/wp-content/plugins/hyperkit/modules/` | Ships with HyperKit. Cannot be deleted, only toggled. |
| **User-uploaded** | `/wp-content/uploads/hyperkit-modules/` | Survives plugin updates. Can be toggled or deleted. |

User-uploaded modules don't get overwritten when you update HyperKit, because they live in `uploads/` (same as media files).

### Default state for new modules
- **Built-in:** enabled by default.
- **Uploaded:** disabled by default — you opt in explicitly after upload.

### Fatal-error guard
If a module throws a fatal PHP error while loading, HyperKit automatically disables it and shows an admin notice. The site never white-screens because of a bad module.

---

## Uploading a module

1. Visit **HyperKit → Add Module**.
2. Drop a `.zip` into the dropzone (or click to browse).
3. The module appears on the **Modules** page, disabled by default.
4. Toggle it on.

Upload security:
- Capability gate: `install_plugins` (same cap WordPress uses for plugin uploads).
- Nonce-checked, file-size capped (5 MB), zip-only, mime-validated.
- Extracts to a temp directory first; only commits to the final location after the header is validated.
- Slugs must match `^[a-z0-9_-]+$` and cannot collide with a built-in module.

Re-uploading a zip with the same slug overwrites the existing module (treated as an update).

---

## Authoring a new module

### Folder structure

```
my-widget/
├── module.php          (required)
├── class-widget.php
├── assets/
│   ├── css/
│   └── js/
└── screenshot.png      (optional — shown on the Modules page)
```

### `module.php`

The header tells HyperKit how to display the module. The file must also `return` the class name:

```php
<?php
/**
 * Module Name: My Widget
 * Description: One-line summary shown on the Modules card.
 * Version:     1.0.0
 * Author:      Your Name
 * Slug:        my_widget
 */

if ( ! defined( 'ABSPATH' ) ) { exit; }

require_once __DIR__ . '/class-widget.php';

class HK_Module_MyWidget extends HK_Module {
    public function register() {
        add_action( 'elementor/widgets/register', function( $manager ) {
            $manager->register( new HK_MyWidget() );
        });
    }
}

return 'HK_Module_MyWidget';
```

### Widget class

Extend `HK_Widget_Base` so your widget automatically lives in the **HyperKit** Elementor category:

```php
class HK_MyWidget extends HK_Widget_Base {
    public function get_name()  { return 'hk_my_widget'; }
    public function get_title() { return 'My Widget'; }
    public function get_icon()  { return 'eicon-star'; }

    protected function register_controls() { /* … */ }
    protected function render() { /* … */ }
}
```

### Packaging

Zip the contents of your module folder so `module.php` is at the top level:

```
my-widget.zip
├── module.php
├── class-widget.php
└── assets/
```

Wrapping everything in a parent folder is also fine — HyperKit handles both layouts.

### Shared assets

If your widget needs Slick or the HyperKit shared CSS, list the registered handles instead of bundling your own copy:

```php
public function get_style_depends() {
    return array(
        HK_Assets::HANDLE_SLICK_CSS,
        HK_Assets::HANDLE_SLICK_THEME,
        HK_Assets::HANDLE_SHARED_CSS,
    );
}

public function get_script_depends() {
    return array( HK_Assets::HANDLE_SLICK_JS );
}
```

This way two modules using Slick won't load it twice on the same page.

---

## File layout

```
hyperkit/
├── hyperkit.php                          ← bootstrap
├── README.md                             ← this file
├── includes/
│   ├── class-hyperkit.php                ← main plugin singleton
│   ├── class-hk-modules.php              ← module discovery + loader
│   ├── class-hk-settings.php             ← admin pages
│   ├── class-hk-upload.php               ← zip upload handler
│   ├── class-hk-assets.php               ← shared asset registry
│   ├── abstract-hk-module.php            ← module base class
│   └── abstract-hk-widget.php            ← widget base class
├── assets/
│   ├── css/
│   │   ├── admin.css                     ← settings-page styling
│   │   └── hyperkit-shared.css           ← frontend CSS variables
│   └── js/
│       └── admin.js                      ← drag-drop upload
├── modules/
│   ├── team-carousel/
│   │   ├── module.php
│   │   ├── class-cpt.php
│   │   ├── class-meta.php
│   │   ├── class-widget.php
│   │   └── assets/
│   └── archive-timeline/
│       ├── module.php
│       ├── class-widget.php
│       └── assets/
└── languages/
```

---

## Settings reference

| Option | Stored as | Purpose |
|--------|-----------|---------|
| `hyperkit_active_modules` | `array<slug, bool>` | Which modules are toggled on. |
| `hyperkit_broken_modules` | `array<slug, {message, time}>` | Modules auto-disabled after a fatal error. Cleared when you re-enable a module manually. |
| `hyperkit_sentinel_migrated` | `1` | One-time flag set when an older install's `hyperkit_loading_module` option is cleaned up on first load. |

The fatal-error guard uses a tiny sentinel file at `/wp-content/uploads/hyperkit-modules/.loading-module` rather than the database — it's faster (no DB writes on every page load) and survives a PHP fatal the same way an option would.

---

## License

GPL v2 or later. Built by [The Hyper Studio](https://thehyperstudio.us/).
