<?php
/**
 * Uninstall handler for Squad Modules Lite.
 *
 * Fired by WordPress when the user deletes the plugin from the Plugins screen.
 * Removes every piece of plugin-owned data: options, transients and the custom
 * fields table.
 *
 * Multisite: WordPress executes this file exactly once, in the context of the
 * network's primary site, so the network is swept explicitly here — each site is
 * switched into, cleaned, and restored. All plugin data is per-site (options via
 * `update_option`, table via `$wpdb->prefix`), so there is no network-level
 * (`sitemeta`) data to remove.
 *
 * Freemius: shipping a custom `uninstall.php` supersedes the uninstall hook the
 * Freemius SDK registers, so the plugin is bootstrapped once and the Freemius
 * uninstall event is fired explicitly to keep its own account/telemetry cleanup
 * intact.
 *
 * @package DiviSquad
 * @author  The WP Squad <support@squadmodules.com>
 * @since   4.4.1
 */

declare( strict_types=1 );

// Bail unless WordPress is genuinely uninstalling this plugin.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/**
 * Fire the Freemius uninstall event.
 *
 * Loading the main plugin file re-initialises the singleton and the Freemius SDK
 * (both guard against double-init) and exposes `divi_squad_fs()`. Wrapped so any
 * failure while bootstrapping never aborts the data cleanup below.
 */
$divi_squad_main_file = __DIR__ . '/squad-modules-for-divi.php';
if ( is_readable( $divi_squad_main_file ) ) {
	try {
		require_once $divi_squad_main_file;

		if ( function_exists( 'divi_squad_fs' ) ) {
			divi_squad_fs()->_uninstall_plugin_event();
		}
	} catch ( \Throwable $divi_squad_uninstall_error ) {
		// Freemius unavailable at uninstall — continue with data removal.
		unset( $divi_squad_uninstall_error );
	}
}

/**
 * Remove all plugin data belonging to the current site.
 *
 * Deletes every option and transient under the two prefixes the plugin owns
 * (`divi_squad_` and `divi-squad_`) and drops the per-site custom fields table.
 * Underscores are escaped for `LIKE` so they match literally rather than as the
 * single-character wildcard.
 *
 * @return void
 */
function divi_squad_uninstall_clean_current_site(): void {
	global $wpdb;

	$prefix_underscore = $wpdb->esc_like( 'divi_squad_' ) . '%';
	$prefix_dash       = $wpdb->esc_like( 'divi-squad_' ) . '%';

	// phpcs:disable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-shot uninstall cleanup; caching is irrelevant and there is no core API for prefix-wildcard deletion.

	// Options (including autoloaded ones).
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
			$prefix_underscore,
			$prefix_dash
		)
	);

	// Transients — value rows and their timeout rows, for both prefixes.
	$wpdb->query(
		$wpdb->prepare(
			"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s OR option_name LIKE %s",
			$wpdb->esc_like( '_transient_divi_squad_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_divi_squad_' ) . '%',
			$wpdb->esc_like( '_transient_divi-squad_' ) . '%',
			$wpdb->esc_like( '_transient_timeout_divi-squad_' ) . '%'
		)
	);

	// Per-site custom fields table.
	$table = $wpdb->prefix . 'divi_squad_custom_fields';
	$wpdb->query( "DROP TABLE IF EXISTS `{$table}`" ); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table identifier is built from the trusted $wpdb->prefix, not user input.

	// phpcs:enable WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
}

if ( is_multisite() ) {
	// `number => 0` lifts the default 100-site cap so the entire network is swept.
	$divi_squad_site_ids = get_sites(
		array(
			'fields'   => 'ids',
			'number'   => 0,
			'spam'     => null,
			'deleted'  => null,
			'archived' => null,
		)
	);

	foreach ( $divi_squad_site_ids as $divi_squad_site_id ) {
		switch_to_blog( (int) $divi_squad_site_id );
		divi_squad_uninstall_clean_current_site();
		restore_current_blog();
	}
} else {
	divi_squad_uninstall_clean_current_site();
}
