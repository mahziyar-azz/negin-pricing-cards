# Negin Pricing Cards

[![License: MITNC-1.0](https://img.shields.io/badge/License-MITNC--1.0-red.svg)](LICENSE)

Dynamic, configurable Persian RTL pricing cards plugin for WordPress built for **3300.ir (Negin Ertebat)**. Design, preview, and switch between multiple pricing card variations from a Persian RTL admin panel, then embed them anywhere with a lightweight shortcode — **zero frontend JavaScript** and conditional CSS/font loading tailored for **WP Rocket** and **Woodmart** (light & dark mode).

## Key Features

- **Unlimited configurable plans & features** — add, edit, reorder, duplicate, or remove cards and nested feature items (`✓` included / `×` excluded) without touching code.
- **Multiple saved design variations** — build and store unlimited variations, preview each live (Desktop/Mobile, Light/Dark), and promote any variation to the **Main (Active) Design** in one click.
- **3 card layouts** — `boxed_features` (glowing box around features), `boxed_description` (glowing box around short description), and `unified_box` (description + features in one box).
- **Full Light & Dark Mode color control** — 20 independent color tokens per mode plus one-click presets (`coral_classic`, `woodmart_teal`, `modern_slate`). Automatically integrates with Woodmart Child Option A dark-mode selectors (`html.dark-mode`, `body.dark-mode`, `[data-theme="dark"]`, `.wd-dark`).
- **Independent typography & weights** — separate font family and font weight (`100`–`900`) controls for:
  1. Card title (`طرح یاقوت / زمرد / الماسی`)
  2. Price & unit (`۹۹۰,۰۰۰ / تومان`) — price weight and unit weight configurable independently
  3. Features & description
  4. CTA button & discount ribbon
- **Self-hosted Persian WOFF2 fonts** — conditionally loaded only when a page's shortcode variation actually uses them (`IRANSansWeb FaNum`, `Yekan Bakh FaNum`, `Lalezar`), or fall back to the active theme font with zero extra downloads.
- **Performance & WP Rocket ready** — zero frontend JS, scoped inline CSS variables, `contain: layout style`, lazy-loaded 3D gem WebP icons (`128px` / `256px` `srcset`), and automatic `rocket_clean_domain()` + `wp_cache_flush()` purge on save/activate/delete/reset.
- **Persian RTL admin editor** — full RTL interface with stacked full-width live preview beneath the controls panel and HTTP-safe shortcode copy buttons (with `execCommand('copy')` fallback when `navigator.clipboard` is unavailable).

## Tech Stack & Requirements

- **WordPress:** `6.5+` (tested on `7.1.2`)
- **PHP:** `8.0+` (tested on `8.5.12`)
- **Locale / Direction:** `fa_IR` (RTL)
- **Theme / Builder compatibility:** Woodmart (light & dark mode), Elementor (shortcode detected inside `_elementor_data`)
- **Caching:** WP Rocket (`rocket_clean_domain()` invoked automatically on changes)
- **Frontend assets:** Pure CSS (zero JS), self-hosted `.woff2` fonts, optimized `.webp` gem icons

## Installation

### Option 1: Upload ZIP in WordPress Admin

1. Download or build `negin-pricing-cards-<version>.zip` (latest: `negin-pricing-cards-0.2.0-beta.6.zip`).
2. In WordPress Admin, go to **افزونه‌ها → افزودن افزونه → بارگذاری افزونه**.
3. Choose the ZIP file, click **هم‌اکنون نصب کن**, and replace the existing version if upgrading.
4. Click **فعال‌سازی**.
5. Open **کارت‌های تعرفه** in the WordPress admin sidebar.

### Option 2: Manual / WP-CLI

```bash
unzip negin-pricing-cards-<version>.zip -d /path/to/wp-content/plugins/
wp plugin activate negin-pricing-cards
```

## Shortcode Usage

Embed the active (main) design anywhere:

```text
[negin_pricing_cards]
```

Embed a specific saved variation by slug (for example, the default starter variation `main`):

```text
[negin_pricing_cards id="main"]
```

### Supported Attributes

| Attribute | Values | Default | Description |
| --------- | ------ | ------- | ----------- |
| `id` | Variation slug (e.g. `main`) | Active variation | Renders a specific saved design variation. |
| `columns` | `1`, `2`, `3`, `4` | Variation setting | Overrides desktop column count. |
| `layout` | `boxed_features`, `boxed_description`, `unified_box` | Variation setting | Overrides card layout structure. |
| `theme` | `auto`, `light`, `dark` | Variation setting | Forces light/dark mode or follows the site theme. |
| `plans` | Comma-separated plan IDs (e.g. `ruby,emerald`) | All plans | Shows only the listed plans from the variation. |

Example combining overrides:

```text
[negin_pricing_cards id="main" columns="2" theme="dark" plans="emerald,diamond"]
```

## Admin Panel Overview

Open **کارت‌های تعرفه** in the WordPress sidebar:

- **Dashboard:** View all saved variations with color swatches, layout/card/column metadata, one-click copyable shortcodes, **انتخاب به عنوان طرح اصلی** (switch active design), duplicate, delete (at least 1 variation is always retained), and reset to defaults.
- **Editor:** Stacked layout with 4 configuration tabs on top and a full-width **پیش‌نمایش زنده** (Live Preview) underneath:
  1. **کارت‌ها و ویژگی‌ها** — plan accordion items, title, icon picker (`ruby`, `emerald`, `diamond`, custom Media Library image, or `none`), price/old price/unit, description, discount ribbon, featured flag, optional per-card accent color, CTA button/URL, and nested feature repeater.
  2. **رنگ‌بندی و حالت تاریک** — one-click color presets, dark mode behavior (`auto` / `light` / `dark`), and 20 color pickers each for Light Mode and Dark Mode.
  3. **تایپوگرافی و چیدمان** — card layout selector, columns, ribbon position (`راست` / `چپ`), 4 independent typography cards (font + weight), and 9 range sliders (font sizes, icon size, border radius/width, glow opacity).
  4. **سربرگ و شورت‌کد** — unique slug, optional section eyebrow/title/subtitle, footer note, and shortcode helper.

## Typography & Self-Hosted Fonts

Only the font stylesheet(s) actually selected by the rendered variation are enqueued on a page.

| Option Key | Font Family | Stylesheet | Available Weights |
| ---------- | ----------- | ---------- | ----------------- |
| `iransans` | `NPC-IRANSans` (`IRANSansWeb FaNum`) | `assets/css/font-iransans.css` | `200`, `300`, `400`, `500`, `700`, `900` |
| `yekanbakh` | `NPC-YekanBakh` (`Yekan Bakh FaNum`) | `assets/css/font-yekanbakh.css` | `100`, `200`, `300`, `400`, `500`, `600`, `700`, `800`, `900` |
| `lalezar` | `NPC-Lalezar` (`Lalezar`) | `assets/css/font-lalezar.css` | `400` only |
| `theme` | `inherit` (active theme font) | None (0 KB download) | Depends on theme |

> **Heading specificity:** `.npc-wrap .npc-card-title` and `.npc-wrap .npc-section-title` apply `!important` to `font-family` and `font-weight` so WordPress admin, Woodmart/Elementor, or RTL font plugins cannot override the selected title typography.

## Performance & WP Rocket Compatibility

- **Zero frontend JavaScript** — all interactivity (hover lift, focus ring, responsive grid, dark mode switching) is pure CSS.
- **Conditional asset loading** — `NPC_Shortcode::register_and_maybe_enqueue()` scans `post_content` and Elementor `_elementor_data` for `[negin_pricing_cards` before enqueueing `npc-cards` or any font stylesheet.
- **Per-variation font loading** — parses referenced variation `id` attributes so unused font files never download.
- **Late-render safe** — if a shortcode renders outside `post_content` (widgets, templates, `do_shortcode()`), CSS is registered on demand and emitted in a minimal scoped `<style id="npc-var-<id>">` tag.
- **Automatic cache purge** — saving, activating, duplicating, deleting, resetting, or migrating variations calls `rocket_clean_domain()` (if WP Rocket is active) and `wp_cache_flush()`.

## Architecture

### Directory Structure

```text
negin-pricing-cards.php        # Plugin bootstrap, header, constants, activation hook
uninstall.php                  # Deletes only this plugin's wp_options entries
VERSION                        # Single source of truth for plugin version
CHANGELOG.md                   # Release/beta changelog
includes/
├── class-npc-plugin.php       # Hook coordinator (shortcode, admin, one-time migrations)
├── class-npc-defaults.php     # Layouts, fonts, weights, gem icons, presets, starter data
├── class-npc-repository.php   # CRUD, strict sanitization, legacy migration, cache purge
├── class-npc-shortcode.php    # Conditional asset loader, CSS variable builder, HTML renderer
└── class-npc-admin.php        # Persian RTL dashboard, editor tabs, handlers, notices
assets/
├── css/
│   ├── cards.css              # Frontend & live preview stylesheet (zero JS, RTL)
│   ├── admin.css              # Admin dashboard, editor, stacked live preview styles
│   ├── font-iransans.css      # Self-hosted IRANSansWeb(FaNum) @font-face rules
│   ├── font-yekanbakh.css     # Self-hosted Yekan Bakh FaNum @font-face rules
│   └── font-lalezar.css       # Self-hosted Lalezar @font-face rule
├── js/
│   └── admin.js               # Admin-only live preview, repeaters, tabs, copy fallback
├── fonts/                     # Self-hosted WOFF2/TTF font assets
└── img/gems/                  # Ruby, emerald, diamond WebP icons (128px & 256px)
```

### WordPress Options (`wp_options`)

All options are stored with `autoload = false` and cleaned up on uninstall:

| Option Key | Purpose |
| ---------- | ------- |
| `npc_variations` | Associative array of saved design variations keyed by slug (`main`, etc.). |
| `npc_active_variation_id` | Slug of the current **Main (Active) Design**. |
| `npc_label_cleanup_v1` | Marker for legacy label cleanup. |
| `npc_migration_v2` | Marker for one-time migration renaming legacy starter ID `main-pdf` → `main` and stripping legacy labels. |

### Security

- All admin actions require `manage_options` capability and valid WordPress nonces (`check_admin_referer`).
- All variation inputs are sanitized field-by-field (`sanitize_key`, `sanitize_text_field`, `sanitize_textarea_field`, `sanitize_hex_color`, `esc_url_raw`, clamped integers, allowlisted layouts/fonts/weights).
- All rendered HTML values are escaped with `esc_html`, `esc_attr`, or `esc_url`.

## Packaging

Build a clean installable ZIP containing only the plugin runtime files (excluding `.ui-backup/`, `.agents/`, `FTP_INFO.md`, design source files, and previous `.zip` archives):

```bash
python3 - <<'PY'
import os, zipfile

root = os.getcwd()
ver = open(os.path.join(root, 'VERSION')).read().strip()
zip_name = f'negin-pricing-cards-{ver}.zip'

include_files = ['negin-pricing-cards.php', 'uninstall.php', 'VERSION', 'CHANGELOG.md']
include_dirs = ['includes', 'assets']

with zipfile.ZipFile(zip_name, 'w', zipfile.ZIP_DEFLATED) as zf:
    for f in include_files:
        zf.write(os.path.join(root, f), f'negin-pricing-cards/{f}')
    for d in include_dirs:
        for dirpath, _, filenames in os.walk(os.path.join(root, d)):
            for fn in sorted(filenames):
                fp = os.path.join(dirpath, fn)
                rel = os.path.relpath(fp, root)
                zf.write(fp, f'negin-pricing-cards/{rel}')
print(f'Built {zip_name}')
PY
```

Keep server/FTP deployment credentials in a local-only file (`FTP_INFO.md`, git-ignored and excluded from ZIP builds).

## Troubleshooting

- **Changes not visible on the frontend:** Clear WP Rocket / browser cache, and confirm you're viewing the active variation (or the right `id="..."` attribute).
- **Card title font or weight doesn't look different:** Make sure you updated to `0.2.0-beta.4` or newer (fixes heading CSS overrides from admin/theme rules), and note that `Lalezar` only has weight `400`.
- **Shortcode copy button shows `خطا` on plain HTTP:** Upgrade to `0.1.0-beta.3+`, which falls back to a hidden `<textarea>` + `document.execCommand('copy')` when `window.isSecureContext` is `false`.
- **Old page still references `id="main-pdf"`:** Version `0.2.0-beta.6` migrates the stored variation slug to `main` automatically; update any hardcoded shortcode to `[negin_pricing_cards id="main"]` (or `[negin_pricing_cards]`).
- **PHP errors:** Enable `WP_DEBUG` / `WP_DEBUG_LOG` and check `wp-content/debug.log`; check browser DevTools (`F12`) Console for admin JS errors.

## Changelog

See [CHANGELOG.md](CHANGELOG.md) for the full version history. Current version is stored in [VERSION](VERSION).

## License

This repository is distributed under the **MITNC-1.0 License (MIT + No Claude)** — see [LICENSE](LICENSE) for full terms. Note that MITNC-1.0 is a **source-available** license (not OSI-approved open source), so GitHub displays it as **Other**.

> The WordPress plugin file header in [negin-pricing-cards.php](negin-pricing-cards.php) currently retains `GPL-2.0-or-later`.
