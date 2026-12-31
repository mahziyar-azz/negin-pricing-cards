<?php
/**
 * Core plugin hook coordinator.
 */

defined( 'ABSPATH' ) || exit;

class NPC_Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var self|null
	 */
	private static ?self $instance = null;

	/**
	 * Return singleton instance.
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Register plugin hooks.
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
