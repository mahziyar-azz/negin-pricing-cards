<?php
/**
 * Shortcode renderer for `[negin_pricing_cards]` with conditional asset loading.
 *
 * Scans singular post content and Elementor `_elementor_data` meta so stylesheets
 * and self-hosted WOFF2 font files only load on pages that actually render pricing
 * cards. Outputs zero frontend JavaScript for optimal Core Web Vitals and WP
 * Rocket compatibility.
 *
 * @package   Negin_Pricing_Cards
 * @author    Mahziyar azimzadeh
 * @copyright Copyright (c) 2026 Mahziyar azimzadeh
 * @link      https://github.com/mahziyar-azz/negin-pricing-cards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Handles shortcode registration, conditional asset enqueueing, CSS variable
 * generation, and escaped semantic HTML rendering.
 *
 * @since 0.1.0-beta.1
 */
class NPC_Shortcode {

	/**
	 * Track inline CSS handles already printed so multiple renders stay clean.
	 *
	 * @var array<string, bool>
	 */
	private array $printed_styles = array();

	/**
	 * Register the shortcode and conditional `wp_enqueue_scripts` hook.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function register(): void {
		add_shortcode( 'negin_pricing_cards', array( $this, 'handle_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_and_maybe_enqueue' ), 20 );
	}

	/**
	 * Register frontend assets without loading globally; enqueue only when the shortcode is present.
	 *
	 * Inspects `post_content` and Elementor `_elementor_data` on singular views to
	 * detect referenced variation slugs and enqueue only the required font files.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function register_and_maybe_enqueue(): void {
		self::register_frontend_assets();

		if ( ! is_singular() ) {
			return;
		}

		$post_id = get_queried_object_id();
		if ( $post_id <= 0 ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		$haystack = (string) $post->post_content;

		// Detect shortcode inside Elementor JSON data (PROJECT_SPECS: Elementor 4.4.2).
		$elementor_data = get_post_meta( $post_id, '_elementor_data', true );
		if ( is_string( $elementor_data ) && '' !== $elementor_data ) {
			$haystack .= ' ' . $elementor_data;
		}

		if ( ! str_contains( $haystack, '[negin_pricing_cards' ) ) {
			return;
		}

		// Parse referenced variation IDs so only required font files load in <head>.
		$matched_ids = array();
		if ( preg_match_all( '/\[negin_pricing_cards(?:\s+[^\]]*?)?\]/i', $haystack, $matches ) ) {
			foreach ( $matches[0] as $tag ) {
				if ( preg_match( '/\bid\s*=\s*["\']?([a-z0-9_-]+)["\']?/i', $tag, $id_match ) ) {
					$matched_ids[] = sanitize_key( $id_match[1] );
				} else {
					$matched_ids[] = '';
				}
			}
		}

		if ( empty( $matched_ids ) ) {
			$matched_ids[] = '';
		}

		wp_enqueue_style( 'npc-cards' );

		foreach ( array_unique( $matched_ids ) as $vid ) {
			$variation = NPC_Repository::get_variation( '' !== $vid ? $vid : null );
			if ( null === $variation ) {
				continue;
			}
			self::enqueue_variation_fonts( $variation );
			$this->attach_inline_css_once( $variation );
		}
	}

	/**
	 * Register frontend stylesheets once for both frontend pages and admin live preview.
	 *
	 * Uses `filemtime()` as the asset version for reliable cache busting.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public static function register_frontend_assets(): void {
		$cards_css = NPC_PLUGIN_DIR . 'assets/css/cards.css';
		$iran_css  = NPC_PLUGIN_DIR . 'assets/css/font-iransans.css';
		$yekan_css = NPC_PLUGIN_DIR . 'assets/css/font-yekanbakh.css';
		$lale_css  = NPC_PLUGIN_DIR . 'assets/css/font-lalezar.css';

		wp_register_style(
			'npc-font-iransans',
			NPC_PLUGIN_URL . 'assets/css/font-iransans.css',
			array(),
			file_exists( $iran_css ) ? (string) filemtime( $iran_css ) : NPC_VERSION
		);

		wp_register_style(
			'npc-font-yekanbakh',
			NPC_PLUGIN_URL . 'assets/css/font-yekanbakh.css',
			array(),
			file_exists( $yekan_css ) ? (string) filemtime( $yekan_css ) : NPC_VERSION
		);

		wp_register_style(
			'npc-font-lalezar',
			NPC_PLUGIN_URL . 'assets/css/font-lalezar.css',
			array(),
			file_exists( $lale_css ) ? (string) filemtime( $lale_css ) : NPC_VERSION
		);

		wp_register_style(
			'npc-cards',
			NPC_PLUGIN_URL . 'assets/css/cards.css',
			array(),
			file_exists( $cards_css ) ? (string) filemtime( $cards_css ) : NPC_VERSION
		);
	}

	/**
	 * Enqueue only the self-hosted font stylesheet(s) referenced by a variation.
	 *
	 * @since  0.1.0-beta.1
	 * @param  array<string, mixed> $variation Variation data containing typography settings.
	 * @return void
	 */
	public static function enqueue_variation_fonts( array $variation ): void {
		$typo = is_array( $variation['typography'] ?? null ) ? $variation['typography'] : array();
		$used = array(
			(string) ( $typo['title_font'] ?? 'iransans' ),
			(string) ( $typo['price_font'] ?? 'iransans' ),
			(string) ( $typo['body_font'] ?? 'iransans' ),
			(string) ( $typo['button_font'] ?? $typo['title_font'] ?? 'iransans' ),
		);

		if ( in_array( 'iransans', $used, true ) ) {
			wp_enqueue_style( 'npc-font-iransans' );
		}
		if ( in_array( 'yekanbakh', $used, true ) ) {
			wp_enqueue_style( 'npc-font-yekanbakh' );
		}
		if ( in_array( 'lalezar', $used, true ) ) {
			wp_enqueue_style( 'npc-font-lalezar' );
		}
	}

	/**
	 * Render the `[negin_pricing_cards]` shortcode with optional attribute overrides.
	 *
	 * Supported attributes: `id`, `columns` (1-4), `layout`, `theme` (`auto`|`light`|`dark`),
	 * and `plans` (comma-separated plan IDs). Handles late renders (widgets/templates
	 * executed after `wp_head`) by emitting a tiny scoped inline `<style>` tag.
	 *
	 * @since  0.1.0-beta.1
	 * @param  array<string, mixed>|string $atts Shortcode attributes.
	 * @return string Rendered pricing cards HTML (empty string if variation not found).
	 */
	public function handle_shortcode( array|string $atts ): string {
		$atts = shortcode_atts(
			array(
				'id'      => '',
				'columns' => '',
				'layout'  => '',
				'theme'   => '',
				'plans'   => '',
			),
			is_array( $atts ) ? $atts : array(),
			'negin_pricing_cards'
		);

		$id        = sanitize_key( (string) $atts['id'] );
		$variation = NPC_Repository::get_variation( '' !== $id ? $id : null );

		if ( null === $variation ) {
			return '';
		}

		// Ensure assets are queued even when rendered via Shortcoder, widgets, or do_shortcode().
		self::register_frontend_assets();
		wp_enqueue_style( 'npc-cards' );
		self::enqueue_variation_fonts( $variation );

		$overrides = array();
		if ( '' !== $atts['columns'] ) {
			$col = absint( $atts['columns'] );
			if ( $col >= 1 && $col <= 4 ) {
				$overrides['columns'] = $col;
			}
		}
		if ( '' !== $atts['layout'] ) {
			$layout = sanitize_key( (string) $atts['layout'] );
			if ( array_key_exists( $layout, NPC_Defaults::get_layouts() ) ) {
				$overrides['layout'] = $layout;
			}
		}
		if ( '' !== $atts['theme'] ) {
			$theme = sanitize_key( (string) $atts['theme'] );
			if ( in_array( $theme, array( 'auto', 'light', 'dark' ), true ) ) {
				$overrides['theme_mode'] = $theme;
			}
		}
		if ( '' !== $atts['plans'] ) {
			$plan_ids = array_filter(
				array_map( 'sanitize_key', explode( ',', (string) $atts['plans'] ) )
			);
			if ( ! empty( $plan_ids ) ) {
				$overrides['plan_ids'] = $plan_ids;
			}
		}

		$inline_css = '';
		if ( empty( $this->printed_styles[ $variation['id'] ] ) ) {
			$css = self::build_variation_css( $variation );
			if ( wp_style_is( 'npc-cards', 'enqueued' ) && ! wp_style_is( 'npc-cards', 'done' ) ) {
				wp_add_inline_style( 'npc-cards', $css );
			} else {
				// Late shortcode (e.g. footer / Elementor template after wp_head): print tiny scoped style tag.
				$inline_css = '<style id="npc-var-' . esc_attr( (string) $variation['id'] ) . '">' . $css . '</style>';
			}
			$this->printed_styles[ (string) $variation['id'] ] = true;
		}

		return $inline_css . self::render_variation_markup( $variation, $overrides );
	}

	/**
	 * Attach scoped variation CSS variables once via `wp_add_inline_style()`.
	 *
	 * @since  0.1.0-beta.1
	 * @param  array<string, mixed> $variation Variation data.
	 * @return void
	 */
	private function attach_inline_css_once( array $variation ): void {
		$vid = (string) ( $variation['id'] ?? '' );
		if ( '' === $vid || ! empty( $this->printed_styles[ $vid ] ) ) {
			return;
		}
		wp_add_inline_style( 'npc-cards', self::build_variation_css( $variation ) );
		$this->printed_styles[ $vid ] = true;
	}

	/**
	 * Generate scoped CSS custom properties (Light & Dark Mode) for one variation.
	 *
	 * Dark mode selectors align with Woodmart Child Option A and forced `.npc-theme-dark`.
	 *
	 * @since  0.1.0-beta.1
	 * @param  array<string, mixed> $variation Variation data.
	 * @return string Minified scoped CSS ruleset.
	 */
	public static function build_variation_css( array $variation ): string {
		$vid    = sanitize_key( (string) ( $variation['id'] ?? 'main' ) );
		$scope  = '.npc-v-' . $vid;
		$colors = is_array( $variation['colors'] ?? null ) ? $variation['colors'] : NPC_Defaults::get_default_colors();
		$light  = array_merge( NPC_Defaults::get_default_light_colors(), is_array( $colors['light'] ?? null ) ? $colors['light'] : array() );
		$dark   = array_merge( NPC_Defaults::get_default_dark_colors(), is_array( $colors['dark'] ?? null ) ? $colors['dark'] : array() );
		$typo   = array_merge( NPC_Defaults::get_default_typography(), is_array( $variation['typography'] ?? null ) ? $variation['typography'] : array() );
		$fonts  = NPC_Defaults::get_fonts();

		$title_font  = $fonts[ $typo['title_font'] ]['stack'] ?? $fonts['iransans']['stack'];
		$price_font  = $fonts[ $typo['price_font'] ]['stack'] ?? $fonts['iransans']['stack'];
		$body_font   = $fonts[ $typo['body_font'] ]['stack'] ?? $fonts['iransans']['stack'];
		$button_font = $fonts[ $typo['button_font'] ?? $typo['title_font'] ]['stack'] ?? $title_font;
		$glow_op     = (int) $typo['glow_opacity'];

		$light_vars = sprintf(
			'--npc-card-bg:%s;--npc-card-border:%s;--npc-inner-bg:%s;--npc-inner-border:%s;--npc-inner-glow:%s;'
			. '--npc-title-color:%s;--npc-price-color:%s;--npc-muted-color:%s;--npc-text-color:%s;--npc-off-text-color:%s;'
			. '--npc-check-bg:%s;--npc-check-fg:%s;--npc-cross-bg:%s;--npc-cross-fg:%s;'
			. '--npc-ribbon-bg:%s;--npc-ribbon-fold:%s;--npc-ribbon-text:%s;'
			. '--npc-btn-bg:%s;--npc-btn-hover-bg:%s;--npc-btn-text:%s;'
			. '--npc-font-title:%s;--npc-font-price:%s;--npc-font-body:%s;--npc-font-btn:%s;'
			. '--npc-weight-title:%d;--npc-weight-price:%d;--npc-weight-unit:%d;--npc-weight-body:%d;--npc-weight-btn:%d;'
			. '--npc-size-title:%dpx;--npc-size-price:%dpx;--npc-size-body:%dpx;--npc-size-btn:%dpx;--npc-size-ribbon:%dpx;'
			. '--npc-card-radius:%dpx;--npc-inner-radius:%dpx;--npc-border-width:%dpx;--npc-icon-size:%dpx;',
			$light['card_bg'],
			$light['card_border'],
			$light['inner_bg'],
			$light['inner_border'],
			NPC_Repository::hex_to_rgba( $light['inner_glow'], $glow_op ),
			$light['title_color'],
			$light['price_color'],
			$light['muted_color'],
			$light['text_color'],
			$light['off_text_color'],
			$light['check_bg'],
			$light['check_fg'],
			$light['cross_bg'],
			$light['cross_fg'],
			$light['ribbon_bg'],
			$light['ribbon_fold'],
			$light['ribbon_text'],
			$light['btn_bg'],
			$light['btn_hover_bg'],
			$light['btn_text'],
			$title_font,
			$price_font,
			$body_font,
			$button_font,
			(int) $typo['title_weight'],
			(int) $typo['price_weight'],
			(int) $typo['unit_weight'],
			(int) $typo['body_weight'],
			(int) $typo['button_weight'],
			(int) $typo['title_size'],
			(int) $typo['price_size'],
			(int) $typo['body_size'],
			(int) $typo['button_size'],
			(int) $typo['ribbon_size'],
			(int) $typo['card_radius'],
			(int) $typo['inner_radius'],
			(int) $typo['border_width'],
			(int) $typo['icon_size']
		);

		$dark_vars = sprintf(
			'--npc-card-bg:%s;--npc-card-border:%s;--npc-inner-bg:%s;--npc-inner-border:%s;--npc-inner-glow:%s;'
			. '--npc-title-color:%s;--npc-price-color:%s;--npc-muted-color:%s;--npc-text-color:%s;--npc-off-text-color:%s;'
			. '--npc-check-bg:%s;--npc-check-fg:%s;--npc-cross-bg:%s;--npc-cross-fg:%s;'
			. '--npc-ribbon-bg:%s;--npc-ribbon-fold:%s;--npc-ribbon-text:%s;'
			. '--npc-btn-bg:%s;--npc-btn-hover-bg:%s;--npc-btn-text:%s;',
			$dark['card_bg'],
			$dark['card_border'],
			$dark['inner_bg'],
			$dark['inner_border'],
			NPC_Repository::hex_to_rgba( $dark['inner_glow'], $glow_op ),
			$dark['title_color'],
			$dark['price_color'],
			$dark['muted_color'],
			$dark['text_color'],
			$dark['off_text_color'],
			$dark['check_bg'],
			$dark['check_fg'],
			$dark['cross_bg'],
			$dark['cross_fg'],
			$dark['ribbon_bg'],
			$dark['ribbon_fold'],
			$dark['ribbon_text'],
			$dark['btn_bg'],
			$dark['btn_hover_bg'],
			$dark['btn_text']
		);

		// Dark mode selectors compatible with Woodmart Child Option A + forced .npc-theme-dark class.
		$dark_selectors = implode(
			',',
			array(
				"{$scope}.npc-theme-dark",
				"html.dark-mode {$scope}.npc-theme-auto",
				"body.dark-mode {$scope}.npc-theme-auto",
				"html[data-theme=\"dark\"] {$scope}.npc-theme-auto",
				"body[data-theme=\"dark\"] {$scope}.npc-theme-auto",
				"[data-theme=\"dark\"] {$scope}.npc-theme-auto",
				".wd-dark {$scope}.npc-theme-auto",
			)
		);

		return "{$scope}{{$light_vars}}{$dark_selectors}{{$dark_vars}}";
	}

	/**
	 * Render semantic RTL pricing cards HTML with zero frontend JavaScript.
	 *
	 * All dynamic strings, URLs, and attributes are escaped before output.
	 *
	 * @since  0.1.0-beta.1
	 * @param  array<string, mixed> $variation Variation data.
	 * @param  array<string, mixed> $overrides Optional runtime overrides from shortcode attributes.
	 * @return string Escaped HTML markup.
	 */
	public static function render_variation_markup( array $variation, array $overrides = array() ): string {
		$vid         = sanitize_key( (string) ( $variation['id'] ?? 'main' ) );
		$layout      = (string) ( $overrides['layout'] ?? $variation['layout'] ?? 'boxed_features' );
		$columns     = (int) ( $overrides['columns'] ?? $variation['columns'] ?? 3 );
		$theme_mode  = (string) ( $overrides['theme_mode'] ?? $variation['theme_mode'] ?? 'auto' );
		$typo        = is_array( $variation['typography'] ?? null ) ? $variation['typography'] : NPC_Defaults::get_default_typography();
		$ribbon_pos  = 'left' === ( $typo['ribbon_position'] ?? 'right' ) ? 'left' : 'right';
		$icon_size   = (int) ( $typo['icon_size'] ?? 96 );
		$plans       = is_array( $variation['plans'] ?? null ) ? $variation['plans'] : array();
		$gems        = NPC_Defaults::get_gem_icons();

		if ( ! empty( $overrides['plan_ids'] ) && is_array( $overrides['plan_ids'] ) ) {
			$allowed = array_flip( $overrides['plan_ids'] );
			$plans   = array_values(
				array_filter(
					$plans,
					static fn( $p ) => is_array( $p ) && isset( $allowed[ sanitize_key( (string) ( $p['id'] ?? '' ) ) ] )
				)
			);
		}

		if ( empty( $plans ) ) {
			return '';
		}

		$wrap_classes = array(
			'npc-wrap',
			'npc-v-' . $vid,
			'npc-layout-' . sanitize_key( $layout ),
			'npc-cols-' . max( 1, min( 4, $columns ) ),
			'npc-theme-' . sanitize_key( $theme_mode ),
			'npc-ribbon-' . $ribbon_pos,
		);

		$check_svg = '<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M3.2 8.4L6.4 11.6L12.8 4.8" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>';
		$cross_svg = '<svg viewBox="0 0 16 16" fill="none" aria-hidden="true"><path d="M4.5 4.5L11.5 11.5M11.5 4.5L4.5 11.5" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"/></svg>';
		$arrow_svg = '<svg class="npc-cta-arrow" viewBox="0 0 20 20" fill="none" aria-hidden="true"><path d="M15.5 10H4.5M9.5 15L4.5 10L9.5 5" stroke="currentColor" stroke-width="2.1" stroke-linecap="round" stroke-linejoin="round"/></svg>';

		ob_start();
		?>
		<section class="<?php echo esc_attr( implode( ' ', $wrap_classes ) ); ?>" dir="rtl">
			<?php if ( ! empty( $variation['show_header'] ) ) : ?>
				<header class="npc-section-header">
					<?php if ( '' !== trim( (string) ( $variation['section_eyebrow'] ?? '' ) ) ) : ?>
						<span class="npc-section-eyebrow"><?php echo esc_html( (string) $variation['section_eyebrow'] ); ?></span>
					<?php endif; ?>
					<?php if ( '' !== trim( (string) ( $variation['section_title'] ?? '' ) ) ) : ?>
						<h2 class="npc-section-title"><?php echo esc_html( (string) $variation['section_title'] ); ?></h2>
					<?php endif; ?>
					<?php if ( '' !== trim( (string) ( $variation['section_subtitle'] ?? '' ) ) ) : ?>
						<p class="npc-section-subtitle"><?php echo esc_html( (string) $variation['section_subtitle'] ); ?></p>
					<?php endif; ?>
				</header>
			<?php endif; ?>

			<div class="npc-grid">
				<?php foreach ( $plans as $plan ) : ?>
					<?php
					if ( ! is_array( $plan ) ) {
						continue;
					}
					$title       = (string) ( $plan['title'] ?? '' );
					$icon_type   = (string) ( $plan['icon_type'] ?? 'ruby' );
					$icon_custom = (string) ( $plan['icon_custom'] ?? '' );
					$price       = (string) ( $plan['price'] ?? '' );
					$old_price   = (string) ( $plan['old_price'] ?? '' );
					$unit        = (string) ( $plan['unit'] ?? '' );
					$description = (string) ( $plan['description'] ?? '' );
					$has_ribbon  = ! empty( $plan['ribbon_enabled'] ) && '' !== trim( (string) ( $plan['ribbon_text'] ?? '' ) );
					$is_featured = ! empty( $plan['is_featured'] );
					$accent      = sanitize_hex_color( (string) ( $plan['accent_color'] ?? '' ) );
					$btn_text    = (string) ( $plan['button_text'] ?? 'خرید و تحویل آنی' );
					$btn_url     = (string) ( $plan['button_url'] ?? '#' );
					$new_tab     = ! empty( $plan['open_new_tab'] );
					$features    = is_array( $plan['features'] ?? null ) ? $plan['features'] : array();

					$card_style = '';
					if ( $accent ) {
						$card_style = '--npc-card-border:' . $accent . ';--npc-inner-glow:' . NPC_Repository::hex_to_rgba( $accent, (int) ( $typo['glow_opacity'] ?? 35 ) ) . ';';
					}

					$features_html = '';
					if ( ! empty( $features ) ) {
						$features_html .= '<ul class="npc-features">';
						foreach ( $features as $feat ) {
							if ( ! is_array( $feat ) ) {
								continue;
							}
							$f_text = (string) ( $feat['text'] ?? '' );
							if ( '' === $f_text ) {
								continue;
							}
							$is_on          = ! empty( $feat['included'] );
							$features_html .= '<li class="npc-feature-item ' . ( $is_on ? 'is-on' : 'is-off' ) . '">';
							$features_html .= '<span class="npc-feature-icon" aria-hidden="true">' . ( $is_on ? $check_svg : $cross_svg ) . '</span>';
							$features_html .= '<span class="npc-feature-text">' . esc_html( $f_text ) . '</span>';
							$features_html .= '</li>';
						}
						$features_html .= '</ul>';
					}
					?>
					<article class="npc-card<?php echo $is_featured ? ' is-featured' : ''; ?>"<?php echo '' !== $card_style ? ' style="' . esc_attr( $card_style ) . '"' : ''; ?>>
						<?php if ( $has_ribbon ) : ?>
							<div class="npc-ribbon"><?php echo esc_html( (string) $plan['ribbon_text'] ); ?></div>
						<?php endif; ?>

						<div class="npc-card-top">
							<h3 class="npc-card-title"><?php echo esc_html( $title ); ?></h3>
						</div>

						<?php if ( 'none' !== $icon_type ) : ?>
							<div class="npc-icon-wrap">
								<?php if ( 'custom' === $icon_type && '' !== $icon_custom ) : ?>
									<img class="npc-icon-img" src="<?php echo esc_url( $icon_custom ); ?>" alt="<?php echo esc_attr( $title ); ?>" width="<?php echo esc_attr( (string) $icon_size ); ?>" height="<?php echo esc_attr( (string) $icon_size ); ?>" loading="lazy" decoding="async">
								<?php elseif ( isset( $gems[ $icon_type ] ) ) : ?>
									<img class="npc-icon-img" src="<?php echo esc_url( $gems[ $icon_type ]['128'] ); ?>" srcset="<?php echo esc_url( $gems[ $icon_type ]['128'] ); ?> 1x, <?php echo esc_url( $gems[ $icon_type ]['256'] ); ?> 2x" alt="<?php echo esc_attr( $title ); ?>" width="<?php echo esc_attr( (string) $icon_size ); ?>" height="<?php echo esc_attr( (string) $icon_size ); ?>" loading="lazy" decoding="async">
								<?php endif; ?>
							</div>
						<?php endif; ?>

						<div class="npc-price-block">
							<?php if ( '' !== trim( $old_price ) ) : ?>
								<span class="npc-old-price"><?php echo esc_html( $old_price ); ?></span>
							<?php endif; ?>
							<div class="npc-price-row">
								<span class="npc-price-value"><?php echo esc_html( $price ); ?></span>
								<?php if ( '' !== trim( $unit ) ) : ?>
									<span class="npc-price-unit"><?php echo esc_html( $unit ); ?></span>
								<?php endif; ?>
							</div>
						</div>

						<div class="npc-card-main">
							<?php if ( 'boxed_description' === $layout ) : ?>
								<?php if ( '' !== trim( $description ) ) : ?>
									<div class="npc-inner-box">
										<p class="npc-description"><?php echo esc_html( $description ); ?></p>
									</div>
								<?php endif; ?>
								<?php if ( '' !== $features_html ) : ?>
									<div class="npc-features-wrap"><?php echo $features_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per item above. ?></div>
								<?php endif; ?>
							<?php elseif ( 'unified_box' === $layout ) : ?>
								<div class="npc-inner-box">
									<?php if ( '' !== trim( $description ) ) : ?>
										<p class="npc-description"><?php echo esc_html( $description ); ?></p>
									<?php endif; ?>
									<?php echo $features_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per item above. ?>
								</div>
							<?php else : ?>
								<?php if ( '' !== $features_html ) : ?>
									<div class="npc-inner-box">
										<?php echo $features_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped per item above. ?>
									</div>
								<?php endif; ?>
							<?php endif; ?>
						</div>

						<?php if ( '' !== trim( $btn_text ) ) : ?>
							<div class="npc-cta-wrap">
								<a class="npc-cta" href="<?php echo esc_url( $btn_url ); ?>"<?php echo $new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
									<span><?php echo esc_html( $btn_text ); ?></span>
									<?php echo $arrow_svg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG icon. ?>
								</a>
							</div>
						<?php endif; ?>
					</article>
				<?php endforeach; ?>
			</div>

			<?php if ( ! empty( $variation['show_footer_note'] ) && '' !== trim( (string) ( $variation['footer_note'] ?? '' ) ) ) : ?>
				<p class="npc-footer-note"><?php echo esc_html( (string) $variation['footer_note'] ); ?></p>
			<?php endif; ?>
		</section>
		<?php
		return (string) ob_get_clean();
	}
}
