# 3300.ir (Negin Ertebat) — Technical Stack & Version Specifications

> Generated directly from the running local Docker environment (`3300.ir` + `3300_db`) and WordPress runtime.
> **Last updated:** 2026-12-31
>
> *Note: No passwords, API keys, or secrets are included in this document.*

---

## 1. Core Environment & Server Stack

| Component | Version / Value |
| :--- | :--- |
| **WordPress** | `7.1.2` |
| **PHP** | `8.5.12` (NTS, CLI/Apache module in container) |
| **Apache** | `2.4.69` (Debian, built `2026-10-01`) |
| **Database** | `MariaDB 11.4.13` (`11.4.13-MariaDB-ubu2404`) |
| **Docker — Web Container** | `3300.ir` (image: `3300ir-wp`, port `8000 -> 80`) |
| **Docker — DB Container** | `3300_db` (image: `mariadb:11.4`, port `3306`) |
| **Environment Type** | `local` *(see `PRODUCTION_CHECKLIST.md` before deploying)* |
| **Local Site / Home URL** | `http://192.168.100.123:8000` |
| **Multisite** | Disabled (`false`) |

---

## 2. WordPress Configuration

| Setting | Value |
| :--- | :--- |
| **Locale** | `fa_IR` (RTL enabled) |
| **Timezone** | `UTC+3.5` (Asia/Tehran) |
| **Permalink Structure** | `/%postname%/` |
| **Database Charset / Collation** | `utf8mb4` / `utf8mb4_unicode_520_ci` |
| **Database Table Prefix** | `wp_` |
| **Core Auto-Updates** | Disabled (`WP_AUTO_UPDATE_CORE = false`) |
| **All Automatic Updates** | Disabled (`AUTOMATIC_UPDATER_DISABLED = true`) |
| **WP_DEBUG** | `true` *(local override — review `PRODUCTION_CHECKLIST.md`)* |
| **WP_CACHE** | `true` |

---

## 3. PHP Resource Limits & Extensions

| Directive | Value |
| :--- | :--- |
| `memory_limit` (PHP CLI) | `512M` |
| `WP_MEMORY_LIMIT` | `40M` |
| `WP_MAX_MEMORY_LIMIT` | `512M` |
| `upload_max_filesize` | `128M` |
| `post_max_size` | `128M` |

**Loaded PHP Extensions:**
`bcmath`, `Core`, `ctype`, `curl`, `date`, `dom`, `exif`, `fileinfo`, `filter`, `gd`, `hash`, `iconv`, `imagick`, `intl`, `json`, `lexbor`, `libxml`, `mbstring`, `mysqli`, `mysqlnd`, `openssl`, `pcre`, `PDO`, `pdo_sqlite`, `Phar`, `posix`, `random`, `readline`, `Reflection`, `session`, `SimpleXML`, `sodium`, `SPL`, `sqlite3`, `standard`, `tokenizer`, `uri`, `xml`, `xmlreader`, `xmlwriter`, `Zend OPcache`, `zip`, `zlib`

---

## 4. Themes & Page Builder

| Role | Name | Slug / Directory | Version | Author |
| :--- | :--- | :--- | :--- | :--- |
| **Active Theme (Child)** | Woodmart Child | `woodmart-child` | `1.0.0` | XTemos |
| **Parent Theme** | Woodmart | `woodmart` | `8.5.7` | XTemos |
| **Page Builder** | Elementor | `elementor` | `4.4.2` | Elementor.com |
| **Theme Companion** | Woodmart Core | `woodmart-core` | `1.1.8` | XTemos |

---

## 5. Active Plugins (17)

| Plugin | Version | Author |
| :--- | :--- | :--- |
| **Elementor** | `4.4.2` | Elementor.com |
| **Woodmart Core** | `1.1.8` | — |
| **WP Rocket** | `3.24` | WP Media |
| **WP Rocket \| Enforce Trailing Slash on URLs** | *(unversioned)* | WP Rocket Support Team |
| **Yoast SEO** | `29.1` | Team Yoast |
| **WP-Parsidate** | `6.2.1` | WP-Parsi Team |
| **Mini Scalar (VS Code Multi-Language OpenAPI Codebox)** | `1.1.1` | Negin & Antigravity |
| **Highlighting Code Block** | `2.2.1` | LOOS Inc. |
| **Contact Form 7** | `6.1.6` | Rock Lobster Inc. |
| **WPForms Lite** | `2.0.0.2` | WPForms |
| **WP Mail SMTP** | `4.9.0` | WP Mail SMTP |
| **Captcha Plus by BestWebSoft** | `5.2.1` | BestWebSoft |
| **Shortcoder** | `6.5.4` | Aakash Chakravarthy |
| **Classic Widgets** | `0.3` | WordPress Contributors |
| **Fast Smooth Scroll** | `1.0.0` | Felix Arntz |
| **دیالو — دستیار هوشمند سایت** (`dialo-wp`) | `1.0.0` | Dialo |
| **Hello Dolly** | `1.7.2` | Matt Mullenweg |

---

## 6. Inactive Plugins (4)

| Plugin | Version | Author |
| :--- | :--- | :--- |
| **Easy Table of Contents** | `2.0.87.1` | Magazine3 |
| **Enlighter - Customizable Syntax Highlighter** | `4.7.0` | Aenon Dynamics, Andi Dittrich |
| **Goftino** | `1.8` | Ali Rahimi |
| **MCP Adapter** | `0.6.1` | WordPress.org Contributors |

---

## 7. Custom Child Theme Assets & Features

- **Dark Mode:** Option A (Deep Slate & Soft Teal) in `assets/css/dark-mode.css`, toggled via header Lottie button (`assets/js/theme-toggle-lottie.js` + self-hosted `lottie_light.min.js` v5.12.2).
- **Custom Dark Logo:** `assets/img/negin-logo-dark.webp`.
- **Landing Page Custom Sections:** Partner marquee (`includes/partner-marquee.php`), Featured posts (`includes/featured-posts.php`), No-queue SMS banner (`assets/css/no-queue-banner.css` + `[nr_no_queue_banner]`).
- **Hubs & Docs Redesign:** `/docs/` (`assets/css/docs-hub.css`), `/forms/` (`assets/css/forms-hub.css`), `/blog/` (`includes/blog-archive.php`), API/WebService docs (`assets/css/api-docs.css`).
