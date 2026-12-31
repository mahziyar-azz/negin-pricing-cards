<?php
/**
 * Variations storage, strict sanitization, CRUD operations, and WP Rocket cache purge.
 */

defined( 'ABSPATH' ) || exit;

class NPC_Repository {

	/**
	 * Fetch all saved design variations.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function get_all_variations(): array {
		$saved = get_option( NPC_OPTION_VARIATIONS, null );
		if ( ! is_array( $saved ) || empty( $saved ) ) {
			return NPC_Defaults::get_starter_variations();
		}

		$normalized = array();
		foreach ( $saved as $key => $variation ) {
			if ( ! is_array( $variation ) ) {
				continue;
			}
			$id = sanitize_key( (string) ( $variation['id'] ?? $key ) );
			if ( '' === $id ) {
				continue;
			}
			$variation['id']   = $id;
			$normalized[ $id ] = self::merge_variation_defaults( $variation );
		}

		return ! empty( $normalized ) ? $normalized : NPC_Defaults::get_starter_variations();
	}

	/**
	 * Return the active (main) variation ID.
	 */
	public static function get_active_variation_id(): string {
		$all       = self::get_all_variations();
		$active_id = sanitize_key( (string) get_option( NPC_OPTION_ACTIVE_ID, '' ) );

		if ( '' !== $active_id && isset( $all[ $active_id ] ) ) {
			return $active_id;
		}

		return (string) array_key_first( $all );
	}

	/**
	 * Retrieve a variation by ID, falling back to the active variation.
	 *
	 * @param string|null $id Optional variation ID.
	 * @return array<string, mixed>|null
	 */
	public static function get_variation( ?string $id = null ): ?array {
		$all = self::get_all_variations();
		if ( empty( $all ) ) {
			return null;
		}

		if ( null !== $id && '' !== $id ) {
			$clean_id = sanitize_key( $id );
			if ( isset( $all[ $clean_id ] ) ) {
				return $all[ $clean_id ];
			}
			return null;
		}

		$active_id = self::get_active_variation_id();
		return $all[ $active_id ] ?? null;
	}

	/**
	 * Create or update a variation and return the sanitized record.
	 *
	 * @param array<string, mixed> $raw Raw input (already wp_unslash'd).
	 * @return array<string, mixed>
	 */
	public static function save_variation( array $raw ): array {
		$all = self::get_all_variations();

		$clean = self::sanitize_variation( $raw );
		$id    = $clean['id'];

		// Ensure slug uniqueness only when creating a new record (is_new flag).
		if ( ! empty( $raw['_is_new'] ) && isset( $all[ $id ] ) ) {
			$base = $id;
			$n    = 2;
			while ( isset( $all[ $base . '-' . $n ] ) ) {
				++$n;
			}
			$id          = $base . '-' . $n;
			$clean['id'] = $id;
		}

		$clean['updated_at'] = current_time( 'mysql' );
		$all[ $id ]          = $clean;

		update_option( NPC_OPTION_VARIATIONS, $all, false );

		if ( '' === (string) get_option( NPC_OPTION_ACTIVE_ID, '' ) || ! isset( $all[ get_option( NPC_OPTION_ACTIVE_ID, '' ) ] ) ) {
			update_option( NPC_OPTION_ACTIVE_ID, $id, false );
		}

		self::purge_caches();

		return $clean;
	}

	/**
	 * Set the Main (Active) Design.
	 */
	public static function set_active_variation( string $id ): bool {
		$clean_id = sanitize_key( $id );
		$all      = self::get_all_variations();

		if ( ! isset( $all[ $clean_id ] ) ) {
			return false;
		}

		update_option( NPC_OPTION_ACTIVE_ID, $clean_id, false );
		self::purge_caches();

		return true;
	}

	/**
	 * Duplicate an existing variation under a new unique ID.
	 *
	 * @return array<string, mixed>|null
	 */
	public static function duplicate_variation( string $id ): ?array {
		$all      = self::get_all_variations();
		$clean_id = sanitize_key( $id );

		if ( ! isset( $all[ $clean_id ] ) ) {
			return null;
		}

		$copy         = $all[ $clean_id ];
		$base         = $clean_id . '-copy';
		$new_id       = $base;
		$n            = 2;
		while ( isset( $all[ $new_id ] ) ) {
			$new_id = $base . '-' . $n;
			++$n;
		}

		$copy['id']         = $new_id;
		$copy['name']       = $copy['name'] . ' (کپی)';
		$copy['updated_at'] = current_time( 'mysql' );

		$all[ $new_id ] = $copy;
		update_option( NPC_OPTION_VARIATIONS, $all, false );
		self::purge_caches();

		return $copy;
	}

	/**
	 * Delete a variation (always retains at least 1 variation).
	 */
	public static function delete_variation( string $id ): bool {
		$all      = self::get_all_variations();
		$clean_id = sanitize_key( $id );

		if ( ! isset( $all[ $clean_id ] ) || count( $all ) <= 1 ) {
			return false;
		}

		unset( $all[ $clean_id ] );
		update_option( NPC_OPTION_VARIATIONS, $all, false );

		if ( self::get_active_variation_id() === $clean_id || get_option( NPC_OPTION_ACTIVE_ID, '' ) === $clean_id ) {
			$fallback = (string) array_key_first( $all );
			update_option( NPC_OPTION_ACTIVE_ID, $fallback, false );
		}

		self::purge_caches();

		return true;
	}

	/**
	 * Restore starter default variation(s).
	 */
	public static function reset_defaults(): void {
		$defaults = NPC_Defaults::get_starter_variations();
		update_option( NPC_OPTION_VARIATIONS, $defaults, false );
		update_option( NPC_OPTION_ACTIVE_ID, (string) array_key_first( $defaults ), false );
		self::purge_caches();
	}

	/**
	 * One-time admin migration renaming legacy starter ID/labels cleanly without losing user edits.
	 */
	public static function migrate_legacy_defaults(): void {
		if ( '1' === get_option( 'npc_migration_v2', '' ) ) {
			return;
		}

		$changed = false;
		$saved   = get_option( NPC_OPTION_VARIATIONS, null );
		$legacy  = 'main-' . 'pdf';

		if ( is_array( $saved ) ) {
			$legacy_labels = array(
				' (مطابق ' . 'PDF)',
				'(مطابق ' . 'PDF)',
				' (' . 'PDF)',
			);

			$migrated = array();
			foreach ( $saved as $key => $variation ) {
				if ( ! is_array( $variation ) ) {
					$migrated[ $key ] = $variation;
					continue;
				}

				if ( isset( $variation['name'] ) && is_string( $variation['name'] ) ) {
					$cleaned = trim( str_replace( $legacy_labels, '', $variation['name'] ) );
					if ( $cleaned !== $variation['name'] && '' !== $cleaned ) {
						$variation['name'] = $cleaned;
						$changed           = true;
					}
				}

				$new_key = (string) $key;
				$var_id  = (string) ( $variation['id'] ?? $key );
				if ( ( $legacy === $new_key || $legacy === $var_id ) && ! isset( $saved['main'] ) && ! isset( $migrated['main'] ) ) {
					$new_key         = 'main';
					$variation['id'] = 'main';
					$changed         = true;
				}

				$migrated[ $new_key ] = $variation;
			}

			if ( $changed ) {
				update_option( NPC_OPTION_VARIATIONS, $migrated, false );
			}
		}

		if ( $legacy === get_option( NPC_OPTION_ACTIVE_ID, '' ) ) {
			update_option( NPC_OPTION_ACTIVE_ID, 'main', false );
			$changed = true;
		}

		if ( $changed ) {
			self::purge_caches();
		}

		update_option( 'npc_migration_v2', '1', false );
	}

	/**
	 * Purge WP Rocket (and WordPress object cache) after any design update.
	 */
	public static function purge_caches(): void {
		if ( function_exists( 'rocket_clean_domain' ) ) {
			rocket_clean_domain();
		}
		if ( function_exists( 'wp_cache_flush' ) ) {
			wp_cache_flush();
		}
	}

	/**
	 * Merge defaults into a stored variation so newly added keys always exist.
	 *
	 * @param array<string, mixed> $variation Stored variation.
	 * @return array<string, mixed>
	 */
	private static function merge_variation_defaults( array $variation ): array {
		$default_colors = NPC_Defaults::get_default_colors();
		$default_typo   = NPC_Defaults::get_default_typography();

		$colors = is_array( $variation['colors'] ?? null ) ? $variation['colors'] : array();
		$variation['colors'] = array(
			'light' => array_merge( $default_colors['light'], is_array( $colors['light'] ?? null ) ? $colors['light'] : array() ),
			'dark'  => array_merge( $default_colors['dark'], is_array( $colors['dark'] ?? null ) ? $colors['dark'] : array() ),
		);

		$typo = is_array( $variation['typography'] ?? null ) ? $variation['typography'] : array();
		if ( ! isset( $typo['button_font'] ) && isset( $typo['title_font'] ) ) {
			$typo['button_font'] = $typo['title_font'];
		}
		$variation['typography'] = array_merge( $default_typo, $typo );

		$defaults = array(
			'name'             => 'طرح بدون نام',
			'layout'           => 'boxed_features',
			'columns'          => 3,
			'theme_mode'       => 'auto',
			'show_header'      => 0,
			'section_eyebrow'  => '',
			'section_title'    => '',
			'section_subtitle' => '',
			'show_footer_note' => 0,
			'footer_note'      => '',
			'plans'            => array(),
			'updated_at'       => '',
		);

		return array_merge( $defaults, $variation );
	}

	/**
	 * Strictly sanitize a complete variation payload.
	 *
	 * @param array<string, mixed> $raw Raw input.
	 * @return array<string, mixed>
	 */
	public static function sanitize_variation( array $raw ): array {
		$layouts = array_keys( NPC_Defaults::get_layouts() );
		$fonts   = array_keys( NPC_Defaults::get_fonts() );

		$name = sanitize_text_field( (string) ( $raw['name'] ?? 'طرح جدید' ) );
		if ( '' === $name ) {
			$name = 'طرح جدید';
		}

		$id = sanitize_key( (string) ( $raw['id'] ?? '' ) );
		if ( '' === $id ) {
			$id = 'design-' . wp_generate_password( 6, false, false );
		}

		$layout = sanitize_key( (string) ( $raw['layout'] ?? 'boxed_features' ) );
		if ( ! in_array( $layout, $layouts, true ) ) {
			$layout = 'boxed_features';
		}

		$columns = absint( $raw['columns'] ?? 3 );
		if ( $columns < 1 || $columns > 4 ) {
			$columns = 3;
		}

		$theme_mode = sanitize_key( (string) ( $raw['theme_mode'] ?? 'auto' ) );
		if ( ! in_array( $theme_mode, array( 'auto', 'light', 'dark' ), true ) ) {
			$theme_mode = 'auto';
		}

		$default_colors = NPC_Defaults::get_default_colors();
		$raw_colors     = is_array( $raw['colors'] ?? null ) ? $raw['colors'] : array();
		$clean_colors   = array(
			'light' => array(),
			'dark'  => array(),
		);
		foreach ( array( 'light', 'dark' ) as $mode ) {
			$mode_raw = is_array( $raw_colors[ $mode ] ?? null ) ? $raw_colors[ $mode ] : array();
			foreach ( $default_colors[ $mode ] as $token => $fallback ) {
				$hex                             = sanitize_hex_color( (string) ( $mode_raw[ $token ] ?? '' ) );
				$clean_colors[ $mode ][ $token ] = $hex ?: $fallback;
			}
		}

		$default_typo = NPC_Defaults::get_default_typography();
		$raw_typo     = is_array( $raw['typography'] ?? null ) ? $raw['typography'] : array();
		$valid_weights = array_map( 'intval', array_keys( NPC_Defaults::get_font_weights() ) );

		$clean_weight = static function ( mixed $value, int $fallback ) use ( $valid_weights ): int {
			$w = (int) $value;
			return in_array( $w, $valid_weights, true ) ? $w : $fallback;
		};

		$title_font  = in_array( (string) ( $raw_typo['title_font'] ?? '' ), $fonts, true ) ? (string) $raw_typo['title_font'] : $default_typo['title_font'];
		$button_font = in_array( (string) ( $raw_typo['button_font'] ?? '' ), $fonts, true ) ? (string) $raw_typo['button_font'] : $default_typo['button_font'];

		$clean_typo = array(
			'title_font'      => $title_font,
			'title_weight'    => $clean_weight( $raw_typo['title_weight'] ?? $default_typo['title_weight'], (int) $default_typo['title_weight'] ),
			'price_font'      => in_array( (string) ( $raw_typo['price_font'] ?? '' ), $fonts, true ) ? (string) $raw_typo['price_font'] : $default_typo['price_font'],
			'price_weight'    => $clean_weight( $raw_typo['price_weight'] ?? $default_typo['price_weight'], (int) $default_typo['price_weight'] ),
			'unit_weight'     => $clean_weight( $raw_typo['unit_weight'] ?? $default_typo['unit_weight'], (int) $default_typo['unit_weight'] ),
			'body_font'       => in_array( (string) ( $raw_typo['body_font'] ?? '' ), $fonts, true ) ? (string) $raw_typo['body_font'] : $default_typo['body_font'],
			'body_weight'     => $clean_weight( $raw_typo['body_weight'] ?? $default_typo['body_weight'], (int) $default_typo['body_weight'] ),
			'button_font'     => $button_font,
			'button_weight'   => $clean_weight( $raw_typo['button_weight'] ?? $default_typo['button_weight'], (int) $default_typo['button_weight'] ),
			'title_size'      => self::clamp_int( $raw_typo['title_size'] ?? $default_typo['title_size'], 14, 32 ),
			'price_size'      => self::clamp_int( $raw_typo['price_size'] ?? $default_typo['price_size'], 22, 56 ),
			'body_size'       => self::clamp_int( $raw_typo['body_size'] ?? $default_typo['body_size'], 12, 20 ),
			'button_size'     => self::clamp_int( $raw_typo['button_size'] ?? $default_typo['button_size'], 12, 22 ),
			'ribbon_size'     => self::clamp_int( $raw_typo['ribbon_size'] ?? $default_typo['ribbon_size'], 11, 24 ),
			'card_radius'     => self::clamp_int( $raw_typo['card_radius'] ?? $default_typo['card_radius'], 0, 40 ),
			'inner_radius'    => self::clamp_int( $raw_typo['inner_radius'] ?? $default_typo['inner_radius'], 0, 32 ),
			'glow_opacity'    => self::clamp_int( $raw_typo['glow_opacity'] ?? $default_typo['glow_opacity'], 0, 100 ),
			'border_width'    => self::clamp_int( $raw_typo['border_width'] ?? $default_typo['border_width'], 0, 6 ),
			'icon_size'       => self::clamp_int( $raw_typo['icon_size'] ?? $default_typo['icon_size'], 48, 160 ),
			'ribbon_position' => in_array( (string) ( $raw_typo['ribbon_position'] ?? 'right' ), array( 'right', 'left' ), true ) ? (string) ( $raw_typo['ribbon_position'] ?? 'right' ) : 'right',
		);

		$clean_plans = array();
		$raw_plans   = is_array( $raw['plans'] ?? null ) ? $raw['plans'] : array();
		foreach ( $raw_plans as $plan ) {
			if ( ! is_array( $plan ) ) {
				continue;
			}
			$title = sanitize_text_field( (string) ( $plan['title'] ?? '' ) );
			if ( '' === $title ) {
				continue;
			}

			$plan_id = sanitize_key( (string) ( $plan['id'] ?? '' ) );
			if ( '' === $plan_id ) {
				$plan_id = 'plan-' . wp_generate_password( 6, false, false );
			}

			$icon_type = sanitize_key( (string) ( $plan['icon_type'] ?? 'ruby' ) );
			if ( ! in_array( $icon_type, array( 'ruby', 'emerald', 'diamond', 'custom', 'none' ), true ) ) {
				$icon_type = 'ruby';
			}

			$icon_custom = '';
			if ( ! empty( $plan['icon_custom'] ) ) {
				$icon_custom = esc_url_raw( (string) $plan['icon_custom'] );
			}

			$accent_override = sanitize_hex_color( (string) ( $plan['accent_color'] ?? '' ) );

			$raw_url = trim( (string) ( $plan['button_url'] ?? '' ) );
			if ( '' === $raw_url ) {
				$button_url = '#';
			} elseif ( str_starts_with( $raw_url, '#' ) || str_starts_with( $raw_url, '/' ) ) {
				$button_url = sanitize_text_field( $raw_url );
			} else {
				$button_url = esc_url_raw( $raw_url );
			}

			$clean_features = array();
			$raw_features   = is_array( $plan['features'] ?? null ) ? $plan['features'] : array();
			foreach ( $raw_features as $feat ) {
				if ( ! is_array( $feat ) ) {
					continue;
				}
				$text = sanitize_text_field( (string) ( $feat['text'] ?? '' ) );
				if ( '' === $text ) {
					continue;
				}
				$clean_features[] = array(
					'text'     => $text,
					'included' => empty( $feat['included'] ) ? 0 : 1,
				);
			}

			$clean_plans[] = array(
				'id'             => $plan_id,
				'title'          => $title,
				'icon_type'      => $icon_type,
				'icon_custom'    => $icon_custom,
				'price'          => sanitize_text_field( (string) ( $plan['price'] ?? '' ) ),
				'old_price'      => sanitize_text_field( (string) ( $plan['old_price'] ?? '' ) ),
				'unit'           => sanitize_text_field( (string) ( $plan['unit'] ?? '/ تومان' ) ),
				'description'    => sanitize_textarea_field( (string) ( $plan['description'] ?? '' ) ),
				'ribbon_enabled' => empty( $plan['ribbon_enabled'] ) ? 0 : 1,
				'ribbon_text'    => sanitize_text_field( (string) ( $plan['ribbon_text'] ?? '' ) ),
				'is_featured'    => empty( $plan['is_featured'] ) ? 0 : 1,
				'accent_color'   => $accent_override ?: '',
				'button_text'    => sanitize_text_field( (string) ( $plan['button_text'] ?? 'خرید و تحویل آنی' ) ),
				'button_url'     => $button_url,
				'open_new_tab'   => empty( $plan['open_new_tab'] ) ? 0 : 1,
				'features'       => array_values( $clean_features ),
			);
		}

		return array(
			'id'               => $id,
			'name'             => $name,
			'layout'           => $layout,
			'columns'          => $columns,
			'theme_mode'       => $theme_mode,
			'show_header'      => empty( $raw['show_header'] ) ? 0 : 1,
			'section_eyebrow'  => sanitize_text_field( (string) ( $raw['section_eyebrow'] ?? '' ) ),
			'section_title'    => sanitize_text_field( (string) ( $raw['section_title'] ?? '' ) ),
			'section_subtitle' => sanitize_textarea_field( (string) ( $raw['section_subtitle'] ?? '' ) ),
			'show_footer_note' => empty( $raw['show_footer_note'] ) ? 0 : 1,
			'footer_note'      => sanitize_textarea_field( (string) ( $raw['footer_note'] ?? '' ) ),
			'colors'           => $clean_colors,
			'typography'       => $clean_typo,
			'plans'            => array_values( $clean_plans ),
			'updated_at'       => current_time( 'mysql' ),
		);
	}

	/**
	 * Convert hex color + opacity percent (0..100) to rgba() string.
	 */
	public static function hex_to_rgba( string $hex, int $opacity_percent ): string {
		$hex = ltrim( trim( $hex ), '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		if ( 6 !== strlen( $hex ) || ! ctype_xdigit( $hex ) ) {
			$hex = 'f98866';
		}
		$r     = hexdec( substr( $hex, 0, 2 ) );
		$g     = hexdec( substr( $hex, 2, 2 ) );
		$b     = hexdec( substr( $hex, 4, 2 ) );
		$alpha = round( max( 0, min( 100, $opacity_percent ) ) / 100, 2 );

		return "rgba({$r}, {$g}, {$b}, {$alpha})";
	}

	/**
	 * Clamp an integer value inside [min, max].
	 */
	private static function clamp_int( mixed $value, int $min, int $max ): int {
		$int = (int) $value;
		if ( $int < $min ) {
			return $min;
		}
		if ( $int > $max ) {
			return $max;
		}
		return $int;
	}
}
