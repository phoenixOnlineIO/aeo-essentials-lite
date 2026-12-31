<?php
/**
 * Deletes Lite's data, only if the administrator chose that beforehand.
 *
 * Self-contained: exact names only, and never Pro's keys.
 *
 * @package phx\AeoEssentials
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

( static function (): void {
	$clean = static function (): void {
		$settings = get_option( 'phx_aeo_essentials_settings' );
		if ( ! is_array( $settings ) || true !== ( $settings['delete_data'] ?? false ) ) {
			return;
		} // if
		foreach ( array( '_phx_aeo_essentials_faqs', '_phx_aeo_essentials_item', '_phx_aeo_essentials_check' ) as $key ) {
			delete_metadata( 'post', 0, $key, '', true );
		} // foreach
		foreach ( array( 'directory', 'directory_gen', 'directory_lock', 'settings' ) as $name ) {
			delete_option( 'phx_aeo_essentials_' . $name );
		} // foreach
		// Users are shared across a network, so another site may still need profiles.
		if ( ! is_multisite() ) {
			delete_metadata( 'user', 0, '_phx_aeo_essentials_author', '', true );
		} // if
	};

	if ( ! is_multisite() ) {
		$clean();
		return;
	} // if
	$site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $site_ids as $site_id ) {
		switch_to_blog( $site_id );
		$clean();
		restore_current_blog();
	} // foreach
} )();
