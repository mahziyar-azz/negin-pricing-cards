<?php
/**
 * Default design variations, color palettes, typography choices, and templates.
 *
 * Serves as the authoritative registry for supported layouts, self-hosted font
 * stacks, font weights, built-in gem icon URLs, color presets, and starter
 * pricing card data used on activation or reset.
 *
 * @package   Negin_Pricing_Cards
 * @author    Mahziyar azimzadeh
 * @copyright Copyright (c) 2026 Mahziyar azimzadeh
 * @link      https://github.com/mahziyar-azz/negin-pricing-cards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Provides static default configurations and allowlists for variations.
 *
 * @since 0.1.0-beta.1
 */
class NPC_Defaults {

	/**
	 * Supported card layout modes.
	 *
	 * Keys are persisted as variation layout values and mapped to `.npc-layout-*`
	 * CSS classes during rendering.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, array<string, string>> Layout definitions keyed by slug.
	 */
	public static function get_layouts(): array {
		return array(
			'boxed_features'    => array(
				'label'       => 'کادر دور ویژگی‌ها',
				'description' => '',
			),
			'boxed_description' => array(
				'label'       => 'کادر دور توضیحات کوتاه',
				'description' => '',
			),
			'unified_box'       => array(
				'label'       => 'کادر یکپارچه (توضیحات + ویژگی‌ها)',
				'description' => '',
			),
		);
	}

	/**
	 * Built-in font options (self-hosted WOFF2 families plus theme fallback).
	 *
	 * Selecting `theme` avoids downloading any plugin font files on the frontend.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, array<string, string>> Font labels and CSS stacks keyed by slug.
	 */
	public static function get_fonts(): array {
		return array(
			'iransans'  => array(
				'label' => 'ایران‌سنس (IRANSansWeb FaNum)',
				'stack' => '"NPC-IRANSans", "IRANSansWeb(FaNum)", "IRANSans", Tahoma, sans-serif',
			),
			'yekanbakh' => array(
				'label' => 'یکان بخ (Yekan Bakh FaNum)',
				'stack' => '"NPC-YekanBakh", "Yekan Bakh", "NPC-IRANSans", Tahoma, sans-serif',
			),
			'lalezar'   => array(
				'label' => 'لاله‌زار (Lalezar)',
				'stack' => '"NPC-Lalezar", "Lalezar", "NPC-IRANSans", Tahoma, sans-serif',
			),
			'theme'     => array(
				'label' => 'فونت پیش‌فرض قالب (بدون دانلود اضافی)',
				'stack' => 'inherit',
			),
		);
	}

	/**
	 * Available font weight options mapped to self-hosted WOFF2 font faces.
	 *
	 * @since  0.2.0-beta.2
	 * @return array<string, string> Localized weight labels keyed by numeric CSS weight string.
	 */
	public static function get_font_weights(): array {
		return array(
			'100' => 'بسیار نازک (Thin — 100)',
			'200' => 'خیلی نازک (ExtraLight — 200)',
			'300' => 'نازک (Light — 300)',
			'400' => 'معمولی (Regular — 400)',
			'500' => 'متوسط (Medium — 500)',
			'600' => 'نیمه‌ضخیم (SemiBold — 600)',
			'700' => 'ضخیم (Bold — 700)',
			'800' => 'خیلی ضخیم (ExtraBold — 800)',
			'900' => 'سیاه / سنگین (Black — 900)',
		);
	}

	/**
	 * Built-in 3D gem icon definitions with 1x (128px) and 2x (256px) WebP URLs.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, array<string, string>> Icon labels and asset URLs keyed by icon slug.
	 */
	public static function get_gem_icons(): array {
		$base = NPC_PLUGIN_URL . 'assets/img/gems/';
		return array(
			'ruby'    => array(
				'label' => 'یاقوت (قرمز مرجانی)',
				'128'   => $base . 'ruby-128.webp',
				'256'   => $base . 'ruby-256.webp',
			),
			'emerald' => array(
				'label' => 'زمرد (سبز یشمی)',
				'128'   => $base . 'emerald-128.webp',
				'256'   => $base . 'emerald-256.webp',
			),
			'diamond' => array(
				'label' => 'الماس (آبی یخی)',
				'128'   => $base . 'diamond-128.webp',
				'256'   => $base . 'diamond-256.webp',
			),
		);
	}

	/**
	 * One-click Light/Dark color scheme presets for the admin editor.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, array<string, mixed>> Preset metadata and palettes keyed by preset slug.
	 */
	public static function get_color_presets(): array {
		return array(
			'coral_classic' => array(
				'label'  => 'مرجانی کلاسیک',
				'colors' => self::get_default_colors(),
			),
			'woodmart_teal' => array(
				'label'  => 'فیروزه‌ای نگین (هماهنگ با Woodmart)',
				'colors' => array(
					'light' => array(
						'card_bg'        => '#f8fafc',
						'card_border'    => '#14b8a6',
						'inner_bg'       => '#ffffff',
						'inner_border'   => '#99f6e4',
						'inner_glow'     => '#5eead4',
						'title_color'    => '#0f172a',
						'price_color'    => '#0f172a',
						'muted_color'    => '#64748b',
						'text_color'     => '#1e293b',
						'off_text_color' => '#94a3b8',
						'check_bg'       => '#14b8a6',
						'check_fg'       => '#ffffff',
						'cross_bg'       => '#cbd5e1',
						'cross_fg'       => '#475569',
						'ribbon_bg'      => '#0f766e',
						'ribbon_fold'    => '#115e59',
						'ribbon_text'    => '#ffffff',
						'btn_bg'         => '#0d9488',
						'btn_hover_bg'   => '#0f766e',
						'btn_text'       => '#ffffff',
					),
					'dark'  => self::get_default_dark_colors(),
				),
			),
			'modern_slate'  => array(
				'label'  => 'تاریک مدرن (Deep Slate & Soft Teal)',
				'colors' => array(
					'light' => array(
						'card_bg'        => '#0f172a',
						'card_border'    => '#2dd4bf',
						'inner_bg'       => '#1e293b',
						'inner_border'   => '#334155',
						'inner_glow'     => '#14b8a6',
						'title_color'    => '#f8fafc',
						'price_color'    => '#ffffff',
						'muted_color'    => '#94a3b8',
						'text_color'     => '#e2e8f0',
						'off_text_color' => '#64748b',
						'check_bg'       => '#2dd4bf',
						'check_fg'       => '#0f172a',
						'cross_bg'       => '#334155',
						'cross_fg'       => '#94a3b8',
						'ribbon_bg'      => '#f43f5e',
						'ribbon_fold'    => '#9f1239',
						'ribbon_text'    => '#ffffff',
						'btn_bg'         => '#2dd4bf',
						'btn_hover_bg'   => '#14b8a6',
						'btn_text'       => '#0f172a',
					),
					'dark'  => self::get_default_dark_colors(),
				),
			),
		);
	}

	/**
	 * Default light mode color palette tokens.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, string> Hex color values keyed by semantic token name.
	 */
	public static function get_default_light_colors(): array {
		return array(
			'card_bg'        => '#f7f8fa',
			'card_border'    => '#f98866',
			'inner_bg'       => '#ffffff',
			'inner_border'   => '#ffd4c7',
			'inner_glow'     => '#f98866',
			'title_color'    => '#111827',
			'price_color'    => '#000000',
			'muted_color'    => '#6b7280',
			'text_color'     => '#1f2937',
			'off_text_color' => '#8d929a',
			'check_bg'       => '#78c841',
			'check_fg'       => '#ffffff',
			'cross_bg'       => '#b0b3b8',
			'cross_fg'       => '#1f2937',
			'ribbon_bg'      => '#e62e00',
			'ribbon_fold'    => '#8f1d00',
			'ribbon_text'    => '#ffffff',
			'btn_bg'         => '#ff0000',
			'btn_hover_bg'   => '#d90000',
			'btn_text'       => '#ffffff',
		);
	}

	/**
	 * Default dark mode color palette (Woodmart Child Option A: Deep Slate & Soft Teal).
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, string> Hex color values keyed by semantic token name.
	 */
	public static function get_default_dark_colors(): array {
		return array(
			'card_bg'        => '#162032',
			'card_border'    => '#2dd4bf',
			'inner_bg'       => '#0f172a',
			'inner_border'   => '#293548',
			'inner_glow'     => '#14b8a6',
			'title_color'    => '#f1f5f9',
			'price_color'    => '#ffffff',
			'muted_color'    => '#94a3b8',
			'text_color'     => '#e2e8f0',
			'off_text_color' => '#64748b',
			'check_bg'       => '#2dd4bf',
			'check_fg'       => '#0f172a',
			'cross_bg'       => '#334155',
			'cross_fg'       => '#94a3b8',
			'ribbon_bg'      => '#f43f5e',
			'ribbon_fold'    => '#9f1239',
			'ribbon_text'    => '#ffffff',
			'btn_bg'         => '#14b8a6',
			'btn_hover_bg'   => '#2dd4bf',
			'btn_text'       => '#0f172a',
		);
	}

	/**
	 * Combined default light and dark color palettes.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, array<string, string>> Nested palette arrays with `light` and `dark` keys.
	 */
	public static function get_default_colors(): array {
		return array(
			'light' => self::get_default_light_colors(),
			'dark'  => self::get_default_dark_colors(),
		);
	}

	/**
	 * Default typography, spacing, border, icon, and ribbon settings.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, mixed> Default typography token map.
	 */
	public static function get_default_typography(): array {
		return array(
			'title_font'      => 'iransans',
			'title_weight'    => 700,
			'price_font'      => 'iransans',
			'price_weight'    => 900,
			'unit_weight'     => 500,
			'body_font'       => 'iransans',
			'body_weight'     => 400,
			'button_font'     => 'iransans',
			'button_weight'   => 700,
			'title_size'      => 18,
			'price_size'      => 34,
			'body_size'       => 14,
			'button_size'     => 15,
			'ribbon_size'     => 13,
			'card_radius'     => 22,
			'inner_radius'    => 18,
			'glow_opacity'    => 35,
			'border_width'    => 2,
			'icon_size'       => 96,
			'ribbon_position' => 'right', // right | left
		);
	}

	/**
	 * Blank plan structure rendered inside the admin `<template>` when adding a new card.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, mixed> Default single-plan structure.
	 */
	public static function get_blank_plan(): array {
		return array(
			'id'            => '',
			'title'         => 'طرح جدید',
			'icon_type'     => 'ruby', // ruby | emerald | diamond | custom | none
			'icon_custom'   => '',
			'price'         => '999',
			'old_price'     => '',
			'unit'          => '/ تومان',
			'description'   => 'توضیحات کوتاه این پلن در این بخش نمایش داده می‌شود.',
			'ribbon_enabled'=> 0,
			'ribbon_text'   => 'تخفیف ویژه %',
			'is_featured'   => 0,
			'accent_color'  => '',
			'button_text'   => 'خرید و تحویل آنی',
			'button_url'    => '#',
			'open_new_tab'  => 0,
			'features'      => array(
				array(
					'text'     => 'فلان ویژگی را دارد',
					'included' => 1,
				),
				array(
					'text'     => 'فلان ویژگی را ندارد',
					'included' => 0,
				),
			),
		);
	}

	/**
	 * Starter variation seeded into `wp_options` on plugin activation or reset.
	 *
	 * @since  0.1.0-beta.1
	 * @return array<string, array<string, mixed>> Variations map containing the default `main` design.
	 */
	public static function get_starter_variations(): array {
		$now = current_time( 'mysql' );

		return array(
			'main' => array(
				'id'               => 'main',
				'name'             => 'طرح اصلی نگین',
				'layout'           => 'boxed_features',
				'columns'          => 3,
				'theme_mode'       => 'auto', // auto | light | dark
				'show_header'      => 0,
				'section_eyebrow'  => 'تعرفه‌های سامانه پیامک',
				'section_title'    => 'پلن مناسب کسب‌وکار خود را انتخاب کنید',
				'section_subtitle' => 'تحویل آنی، خطوط اختصاصی و پشتیبانی تخصصی برای ارسال پیامک‌های تبلیغاتی، خدماتی و OTP',
				'show_footer_note' => 0,
				'footer_note'      => 'تمام تعرفه‌ها بدون احتساب مالیات بر ارزش افزوده است. امکان ارتقای پلن در هر زمان وجود دارد.',
				'colors'           => self::get_default_colors(),
				'typography'       => self::get_default_typography(),
				'plans'            => array(
					array(
						'id'             => 'ruby',
						'title'          => 'طرح یاقوت',
						'icon_type'      => 'ruby',
						'icon_custom'    => '',
						'price'          => '۳۹۰,۰۰۰',
						'old_price'      => '',
						'unit'           => '/ تومان',
						'description'    => 'مناسب استارتاپ‌ها و فروشگاه‌های تازه‌کار برای ارسال سریع پیامک‌های اطلاع‌رسانی.',
						'ribbon_enabled' => 0,
						'ribbon_text'    => '',
						'is_featured'    => 0,
						'accent_color'   => '',
						'button_text'    => 'خرید و تحویل آنی',
						'button_url'     => '#order-ruby',
						'open_new_tab'   => 0,
						'features'       => array(
							array( 'text' => 'پنل کاربری تحت وب و گزارش تحویل (DLR)', 'included' => 1 ),
							array( 'text' => 'ارسال پیامک تکی و گروهی', 'included' => 1 ),
							array( 'text' => 'وب‌سرویس REST و JSON پایه', 'included' => 1 ),
							array( 'text' => 'خط اختصاصی ۱۴ رقمی رایگان', 'included' => 0 ),
							array( 'text' => 'پشتیبانی تلفنی و مدیر اکانت اختصاصی', 'included' => 0 ),
						),
					),
					array(
						'id'             => 'emerald',
						'title'          => 'طرح زمرد',
						'icon_type'      => 'emerald',
						'icon_custom'    => '',
						'price'          => '۹۹۰,۰۰۰',
						'old_price'      => '۱,۲۹۰,۰۰۰',
						'unit'           => '/ تومان',
						'description'    => 'پرفروش‌ترین انتخاب برای تیم‌ها و برندهای در حال رشد با تعرفه پیامک اقتصادی و ارسال OTP.',
						'ribbon_enabled' => 1,
						'ribbon_text'    => 'تخفیف ویژه %',
						'is_featured'    => 1,
						'accent_color'   => '',
						'button_text'    => 'خرید و تحویل آنی',
						'button_url'     => '#order-emerald',
						'open_new_tab'   => 0,
						'features'       => array(
							array( 'text' => 'تمامی امکانات طرح یاقوت', 'included' => 1 ),
							array( 'text' => 'ارسال فوق‌سریع پیامک خدماتی و OTP', 'included' => 1 ),
							array( 'text' => 'خط اختصاصی رایگان + مستندات OpenAPI', 'included' => 1 ),
							array( 'text' => 'صف اختصاصی ارسال بدون صف', 'included' => 0 ),
							array( 'text' => 'مدیر اکانت اختصاصی ۲۴/۷', 'included' => 0 ),
						),
					),
					array(
						'id'             => 'diamond',
						'title'          => 'طرح الماسی',
						'icon_type'      => 'diamond',
						'icon_custom'    => '',
						'price'          => '۲,۴۹۰,۰۰۰',
						'old_price'      => '',
						'unit'           => '/ تومان',
						'description'    => 'کامل‌ترین پلن برای سازمان‌ها و حجم ارسال بالا با SLA اختصاصی و Webhook لحظه‌ای.',
						'ribbon_enabled' => 0,
						'ribbon_text'    => '',
						'is_featured'    => 0,
						'accent_color'   => '',
						'button_text'    => 'خرید و تحویل آنی',
						'button_url'     => '#order-diamond',
						'open_new_tab'   => 0,
						'features'       => array(
							array( 'text' => 'تمامی امکانات طرح زمرد', 'included' => 1 ),
							array( 'text' => 'صف اختصاصی ارسال و IP ثابت', 'included' => 1 ),
							array( 'text' => 'Webhook لحظه‌ای و مدیریت سطح دسترسی', 'included' => 1 ),
							array( 'text' => 'قرارداد رسمی و فاکتور ارزش افزوده', 'included' => 1 ),
							array( 'text' => 'مدیر اکانت اختصاصی ۲۴/۷', 'included' => 1 ),
						),
					),
				),
				'updated_at'       => $now,
			),
		);
	}
}
