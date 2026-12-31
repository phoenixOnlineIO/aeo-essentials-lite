<?php
/**
 * Evidence that readers can see who wrote an item.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Authors;

use phx\AeoEssentials\Core\Settings;
use WP_Block;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Author data is only output when a byline is known to be visible.
 */
final class Byline {

	/**
	 * Items whose author box rendered on this request.
	 *
	 * @var array<int,bool>
	 */
	private static array $boxes = array();

	/**
	 * Items whose core author block rendered on this request.
	 *
	 * @var array<int,bool>
	 */
	private static array $blocks = array();

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function start(): void {
		foreach ( array( 'core/post-author', 'core/post-author-name' ) as $name ) {
			add_filter( 'render_block_' . $name, array( self::class, 'noteBlock' ), 99, 3 );
		} // foreach
	} // start()

	/**
	 * Remember that our box rendered.
	 *
	 * @param int $post_id Item ID.
	 * @return void
	 */
	public static function noteBox( int $post_id ): void {
		self::$boxes[ $post_id ] = true;
	} // noteBox()

	/**
	 * Remember that a core author block rendered with some text.
	 *
	 * @param mixed $html     Block output.
	 * @param mixed $block    Parsed block. Unused.
	 * @param mixed $instance Block instance.
	 * @return mixed
	 */
	public static function noteBlock( mixed $html, mixed $block = null, mixed $instance = null ): mixed {
		unset( $block );
		$post_id = $instance instanceof WP_Block ? absint( $instance->context['postId'] ?? 0 ) : 0;
		if ( $post_id > 0 && is_string( $html ) && '' !== trim( wp_strip_all_tags( $html ) ) ) {
			self::$blocks[ $post_id ] = true;
		} // if
		return $html;
	} // noteBlock()

	/**
	 * Whether a byline matching our author records is visible, as far as we know now.
	 *
	 * @param WP_Post $post Item.
	 * @return bool
	 */
	public static function isVisible( WP_Post $post ): bool {
		if ( isset( self::$boxes[ $post->ID ] ) ) {
			return true;
		} // if
		// The theme names the item's own author, so it cannot support a different one chosen here.
		$chosen = Settings::item( $post->ID )['authors'] ?? array();
		if ( array() !== $chosen && array( (int) $post->post_author ) !== $chosen ) {
			return false;
		} // if
		return isset( self::$blocks[ $post->ID ] ) || Settings::hasByline( $post->post_type );
	} // isVisible()
} // class Byline
