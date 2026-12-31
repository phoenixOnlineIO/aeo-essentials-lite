<?php
/**
 * Plugin Name:       AEO Essentials
 * Description:       Author bios, FAQs, structured data and llms.txt from facts you enter once.
 * Version:           0.3.1
 * Requires at least: 7.0
 * Requires PHP:      8.1
 * Update URI:        false
 * Author:            Phoenix Online
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       aeo-essentials
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials;

defined( 'ABSPATH' ) || exit;

const VERSION = '0.3.1';

spl_autoload_register(
	static function ( string $class_name ): void {
		$prefix = __NAMESPACE__ . '\\';
		if ( ! str_starts_with( $class_name, $prefix ) ) {
			return;
		} // if
		$file = __DIR__ . '/src/' . str_replace( '\\', '/', substr( $class_name, strlen( $prefix ) ) ) . '.php';
		if ( is_file( $file ) ) {
			require $file;
		} // if
	}
);

require __DIR__ . '/src/functions.php';

register_activation_hook( __FILE__, array( Core\Settings::class, 'ensure' ) );
add_action( 'plugins_loaded', array( Boot\Plugin::class, 'start' ) );
