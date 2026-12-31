<?php
/**
 * Plugin Name:       Negin Pricing Cards
 * Plugin URI:        https://3300.ir
 * Description:       کارت‌های تعرفه پویا و پلن‌های پیامک با طراحی چندطرحه (Variations)، پیش‌نمایش زنده فارسی RTL، فونت‌های ایران‌سنس و لاله‌زار، حالت تاریک/روشن هماهنگ با Woodmart Child و بارگذاری شرطی سازگار با WP Rocket. از شورت‌کد [negin_pricing_cards] استفاده کنید.
 * Version:           0.3.0-beta.3
 * Requires at least: 6.5
 * Requires PHP:      8.0
 * Author:            Negin Ertebat (3300.ir)
 * Author URI:        https://3300.ir
 * Text Domain:       negin-pricing-cards
 * Domain Path:       /languages
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 */

/**
 * Main plugin bootstrap for Negin Pricing Cards.
 *
 * Defines plugin constants, loads core class files (deferring admin classes
 * outside wp-admin to minimize runtime overhead), registers the activation hook,
 * and initializes the plugin coordinator on `plugins_loaded`.
 *
 * @package   Negin_Pricing_Cards
 * @author    Mahziyar azimzadeh
 * @copyright Copyright (c) 2026 Mahziyar azimzadeh
 * @link      https://github.com/mahziyar-azz/negin-pricing-cards
 */

defined( 'ABSPATH' ) || exit;

$npc_version_file = plugin_dir_path( __FILE__ ) . 'VERSION';
$npc_version      = file_exists( $npc_version_file ) ? trim( (string) file_get_contents( $npc_version_file ) ) : '0.1.0-beta.1';

define( 'NPC_VERSION', '' !== $npc_version ? $npc_version : '0.1.0-beta.1' );
define( 'NPC_PLUGIN_FILE', __FILE__ );
define( 'NPC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'NPC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'NPC_OPTION_VARIATIONS', 'npc_variations' );
define( 'NPC_OPTION_ACTIVE_ID', 'npc_active_variation_id' );

require_once NPC_PLUGIN_DIR . 'includes/class-npc-defaults.php';
require_once NPC_PLUGIN_DIR . 'includes/class-npc-repository.php';
require_once NPC_PLUGIN_DIR . 'includes/class-npc-shortcode.php';
require_once NPC_PLUGIN_DIR . 'includes/class-npc-plugin.php';

if ( is_admin() ) {
	require_once NPC_PLUGIN_DIR . 'includes/class-npc-admin.php';
}

/**
 * Seed initial starter variations on plugin activation without overwriting user data.
 *
 * Stores options with autoload disabled (`false`) so inactive or unrelated pages
 * never incur unnecessary option loading overhead. If variations already exist
 * without an active ID, sets the first available variation as active.
 *
 * @since  0.1.0-beta.1
 * @return void
 */
function npc_activate(): void {
	$existing = get_option( NPC_OPTION_VARIATIONS, null );
	if ( ! is_array( $existing ) || empty( $existing ) ) {
		$defaults = NPC_Defaults::get_starter_variations();
		update_option( NPC_OPTION_VARIATIONS, $defaults, false );
		$first_id = (string) array_key_first( $defaults );
		if ( '' !== $first_id ) {
			update_option( NPC_OPTION_ACTIVE_ID, $first_id, false );
		}
	} elseif ( '' === (string) get_option( NPC_OPTION_ACTIVE_ID, '' ) ) {
		$first_id = (string) array_key_first( $existing );
		if ( '' !== $first_id ) {
			update_option( NPC_OPTION_ACTIVE_ID, $first_id, false );
		}
	}
}
register_activation_hook( __FILE__, 'npc_activate' );

/**
 * Boot the plugin coordinator on the `plugins_loaded` action hook.
 *
 * @since  0.1.0-beta.1
 * @return void
 */
function npc_boot(): void {
	NPC_Plugin::instance()->init();
}
add_action( 'plugins_loaded', 'npc_boot' );
