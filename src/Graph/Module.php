<?php
/**
 * Page data hooks.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Graph;

use phx\AeoEssentials\Authors\Byline;
use phx\AeoEssentials\Core\Encoder;
use phx\AeoEssentials\Core\Settings;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Prints our page data, or fills gaps in another plugin's.
 */
final class Module {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function start(): void {
		Byline::start();
		Enricher::start();
		// Late, so that everything visible has rendered and bylines are known.
		add_action( 'wp_footer', array( self::class, 'output' ), 99 );
	} // start()

	/**
	 * Print our page data when nobody else supplies it.
	 *
	 * @return void
	 */
	public static function output(): void {
		if ( Owner::OURS !== Owner::find()['mode'] ) {
			return;
		} // if
		$nodes = Builder::nodes();
		if ( array() !== $nodes ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- encoded for a script element by Encoder.
			echo Encoder::script( array( '@graph' => $nodes ) ) . "\n";
		} // if
	} // output()

	/**
	 * ID of the page node for an item, when we can be sure of it.
	 *
	 * @param WP_Post $post Item being viewed.
	 * @return string
	 */
	public static function pageId( WP_Post $post ): string {
		if ( ! Settings::isOn( 'graph' ) ) {
			return '';
		} // if
		return Owner::OURS === Owner::find()['mode'] ? Builder::pageId( $post ) : Enricher::pageId();
	} // pageId()
} // class Module
