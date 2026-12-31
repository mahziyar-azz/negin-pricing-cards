<?php
/**
 * Uninstall handler for Negin Pricing Cards.
 *
 * Removes only wp_options entries created by this plugin when deleted via
 * the WordPress Plugins screen. Preserves all unrelated site data.
 *
 * @package   Negin_Pricing_Cards
 * @author    Mahziyar azimzadeh
 * @copyright Copyright (c) 2026 Mahziyar azimzadeh
 * @link      https://github.com/mahziyar-azz/negin-pricing-cards
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'npc_variations' );
delete_option( 'npc_active_variation_id' );
delete_option( 'npc_label_cleanup_v1' );
delete_option( 'npc_migration_v2' );

// Remove legacy early-scaffolding option keys if present.
delete_option( 'npc_settings' );
delete_option( 'npc_plans' );
