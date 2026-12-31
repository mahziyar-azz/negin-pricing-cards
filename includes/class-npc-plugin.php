<?php
/**
 * Core plugin hook coordinator for Negin Pricing Cards.
 *
 * Bootstraps the frontend shortcode renderer on all requests and loads the
 * admin interface and one-time option migrations strictly within wp-admin
 * to keep frontend requests lightweight.
 *
 * @package   Negin_Pricing_Cards
 * @author    Mahziyar azimzadeh
 * @copyright Copyright (c) 2026 Mahziyar azimzadeh
 * @link      https://github.com/mahziyar-azz/negin-pricing-cards
 */

defined( 'ABSPATH' ) || exit;

/**
 * Singleton coordinator responsible for registering shortcode and admin hooks.
 *
 * @since 0.1.0-beta.1
 */
class NPC_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Return the singleton plugin coordinator instance.
	 *
	 * @since  0.1.0-beta.1
	 * @return self Singleton instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register plugin hooks for the current request context.
	 *
	 * Registers the `[negin_pricing_cards]` shortcode everywhere, and restricts
	 * one-time migrations plus admin UI registration to `is_admin()` contexts.
	 *
	 * @since  0.1.0-beta.1
	 * @return void
	 */
	public function init(): void {
		$shortcode = new NPC_Shortcode();
		$shortcode->register();

		if ( is_admin() && class_exists( 'NPC_Admin' ) ) {
			NPC_Repository::migrate_legacy_defaults();
			$admin = new NPC_Admin();
			$admin->register();
		}
	}
}
