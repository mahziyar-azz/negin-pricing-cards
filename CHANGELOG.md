# Changelog

All notable changes to **Negin Pricing Cards** are documented in this file.

## [0.3.0-beta.4] - 2026-12-31
- Updated plugin header `Author` to `Mahziyar Azz` and removed `Author URI`.

## [0.3.0-beta.3] - 2026-12-31
- Added project-wide author attribution (`Mahziyar azimzadeh`, copyright, repository reference) and comprehensive PHPDoc/JSDoc/CSS documentation headers across all 13 source files with zero executable code changes.

## [0.3.0-beta.2] - 2026-12-31
- Removed the version badge pill from the hero header card on the main admin dashboard (version remains shown at the bottom of the dashboard).

## [0.3.0-beta.1] - 2026-12-31
- Added a **ribbon/badge size slider** (`اندازه روبان / بج تخفیف`, `11px`–`24px`, default `13px`) in the Typography & Layout tab that scales both the discount badge font size and padding proportionally in real time.

## [0.2.0-beta.7] - 2026-12-31
- Added a crisp left arrow SVG icon (`←`) after the CTA button text in both the frontend shortcode and admin live preview, with a subtle left-slide hover animation.

## [0.2.0-beta.6] - 2026-12-31
- Renamed the starter variation slug from `main-pdf` to `main` (`[negin_pricing_cards id="main"]`) and the default color preset key from `pdf_coral` to `coral_classic`.
- Extended the one-time admin migration (`NPC_Repository::migrate_legacy_defaults()`) to automatically migrate existing saved `main-pdf` variation records and active ID to `main` without losing user edits.
- Removed all remaining PDF references from plugin code comments.

## [0.2.0-beta.5] - 2026-12-31
- Added a one-time admin migration (`NPC_Repository::cleanup_legacy_pdf_labels()`) to strip legacy `(مطابق PDF)` / `(PDF)` suffixes from already-saved variation names in the WordPress database without resetting user edits.

## [0.2.0-beta.4] - 2026-12-31
- Fixed card title (`h3.npc-card-title`) and section title (`h2.npc-section-title`) fonts and weights being overridden by WordPress admin/theme heading rules by scoping them under `.npc-wrap` with `!important` on `font-family` and `font-weight`.

## [0.2.0-beta.3] - 2026-12-31
- Removed the PDF reference descriptions under the layout cards in the admin panel.
- Removed `(مطابق PDF)` / `(PDF)` from the starter variation name (`طرح اصلی نگین`), preset label (`مرجانی کلاسیک`), section heading (`ساختار کارت`), ribbon position label (`راست`), and reset notice/button.

## [0.2.0-beta.2] - 2026-12-31
- Separated typography into 4 independent sections: card title (`طرح یاقوت / زمرد / الماسی`), price & unit (`۹۹۰,۰۰۰ / تومان`), features & description, and CTA button & ribbon.
- Added font weight selectors (`100` Thin through `900` Black/Heavy) for card title, price number, price unit, features/description, and button/ribbon.
- Enabled additional self-hosted weights: IRANSans `UltraLight (200)` and Yekan Bakh `Thin (100)` + `Hairline (200)`.
- Added backward-compatible fallback in `NPC_Repository::merge_variation_defaults()` so saved variations keep their previous button font (`title_font`) and weights.

## [0.2.0-beta.1] - 2026-12-31
- Added self-hosted **Yekan Bakh FaNum** (`assets/css/font-yekanbakh.css`) as a selectable font option across all typography dropdowns (card titles/buttons, price + unit, and features), loaded conditionally only when used.
- Right-aligned the price and unit block (`.npc-price-block` / `.npc-price-row`) in RTL to match `new cards.pdf`.

## [0.1.0-beta.4] - 2026-12-31
- Stacked the admin Live Preview (`پیش‌نمایش زنده`) full-width underneath the configuration panel instead of side-by-side so cards render cleanly on standard screen widths.
- Updated the Persian hint text in the Colors tab from `سمت چپ` to `پایین`.

## [0.1.0-beta.3] - 2026-12-31
- Fixed shortcode copy button failing with `خطا` on plain HTTP sites by adding a `textarea` + `document.execCommand('copy')` fallback when `navigator.clipboard` is unavailable.

## [0.1.0-beta.2] - 2026-12-31
- Applied the selected price font (`--npc-font-price`) to the price unit (`.npc-price-unit`, e.g. `/ تومان`) as well as the price value.
- Updated the admin typography label to `فونت قیمت و واحد` for clarity.

## [0.1.0-beta.1] - 2026-12-31
- Initial beta build of the dynamic Persian RTL pricing cards plugin based on `new cards.pdf` and `PROJECT_SPECS.md`.
- Added multi-variation design manager with one-click Main (Active) Design switching, duplicate, delete, and reset.
- Added full variation editor with nested feature list repeater (`دارد` / `ندارد`), 3D gem icon selector (`ruby`, `emerald`, `diamond`, custom upload, none), color customization for Light & Dark mode (Woodmart Child Option A), typography selector (`IRANSansWeb(FaNum)`, `Lalezar`, theme font), and 3 PDF wireframe layouts (`boxed_features`, `boxed_description`, `unified_box`).
- Added sticky real-time Live Preview in the admin panel with Light/Dark and Desktop/Mobile toggles.
- Added `[negin_pricing_cards]` shortcode with zero frontend JavaScript, conditional CSS/font loading (`post_content` + Elementor `_elementor_data` detection), and WP Rocket cache purge on save.
