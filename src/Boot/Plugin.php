<?php
/**
 * Lite start-up.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Boot;

use phx\AeoEssentials\Admin\Editor;
use phx\AeoEssentials\Admin\SettingsPage;
use phx\AeoEssentials\Authors\Module as Authors;
use phx\AeoEssentials\Core\CurrentItem;
use phx\AeoEssentials\Core\ItemMeta;
use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Faqs\Module as Faqs;
use phx\AeoEssentials\Graph\Module as Graph;
use const phx\AeoEssentials\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * Starts Lite once, then tells add-ons it is ready.
 */
final class Plugin {

	/**
	 * Supported add-on API versions, as major => highest minor.
	 *
	 * Separate from the plugin version. Keep an old major listed for at least 12 months.
	 */
	public const API = array( 1 => 0 );

	/**
	 * Whether Lite has started on this request.
	 *
	 * @var bool
	 */
	private static bool $started = false;

	/**
	 * Start Lite.
	 *
	 * @return void
	 */
	public static function start(): void {
		if ( true === self::$started ) {
			return;
		} // if
		self::$started = true;

		$authors = Settings::isOn( 'authors' );
		$faqs    = Settings::isOn( 'faqs' );
		$graph   = Settings::isOn( 'graph' );
		if ( $authors || $faqs || $graph ) {
			CurrentItem::start();
			ItemMeta::start();
			add_action( 'init', array( self::class, 'assets' ) );
			Editor::start();
		} // if
		if ( $authors ) {
			Authors::start();
		} // if
		if ( $faqs ) {
			Faqs::start();
		} // if
		if ( $graph ) {
			Graph::start();
		} // if
		if ( is_admin() ) {
			add_action( 'admin_init', array( Settings::class, 'ensure' ) );
			SettingsPage::start();
		} // if

		/**
		 * Fires when Lite is ready for add-ons.
		 *
		 * @param array<int,int> $api Supported API versions, as major => highest minor.
		 */
		do_action( 'phx_aeo_essentials_ready', self::API );
	} // start()

	/**
	 * Register files. Nothing loads until a renderer or screen asks for it.
	 *
	 * @return void
	 */
	public static function assets(): void {
		$url = plugin_dir_url( dirname( __DIR__, 2 ) . '/aeo-essentials.php' );
		wp_register_style( 'phx-aeo-essentials', $url . 'assets/style.css', array(), VERSION );
		wp_register_script( 'phx-aeo-essentials-profile', $url . 'assets/profile.js', array( 'media-editor', 'wp-i18n' ), VERSION, true );
		wp_set_script_translations( 'phx-aeo-essentials-profile', 'aeo-essentials' );
	} // assets()
} // class Plugin
