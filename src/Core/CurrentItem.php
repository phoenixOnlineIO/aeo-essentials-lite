<?php
/**
 * Which item a placement refers to.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Core;

use WP_Post;
use WP_Query;

defined( 'ABSPATH' ) || exit;

/**
 * Finds the current item by reading, never changing, WordPress's query state.
 */
final class CurrentItem {

	/**
	 * Item IDs of each loop now running, innermost last.
	 *
	 * @var array<int,int[]>
	 */
	private static array $loops = array();

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function start(): void {
		add_action(
			'loop_start',
			static function ( mixed $query = null ): void {
				if ( ! $query instanceof WP_Query ) {
					return;
				} // if
				self::$loops[ spl_object_id( $query ) ] = array_map( 'intval', wp_list_pluck( array_filter( (array) $query->posts, 'is_object' ), 'ID' ) );
			}
		);
		add_action(
			'loop_end',
			static function ( mixed $query = null ): void {
				if ( ! $query instanceof WP_Query ) {
					return;
				} // if
				unset( self::$loops[ spl_object_id( $query ) ] );
			}
		);
	} // start()

	/**
	 * Find the item: explicit, then block context, then loop, then the page being viewed.
	 *
	 * @param int $explicit Chosen item ID, or 0.
	 * @param int $context  Block context item ID, or 0.
	 * @return WP_Post|null
	 */
	public static function find( int $explicit = 0, int $context = 0 ): ?WP_Post {
		if ( $explicit > 0 || $context > 0 ) {
			return get_post( $explicit > 0 ? $explicit : $context );
		} // if
		// Outside a loop on a list page, the global post is only a leftover.
		if ( array() !== self::$loops || is_singular() || wp_is_serving_rest_request() ) {
			$post = get_post();
			if ( $post instanceof WP_Post ) {
				return $post;
			} // if
		} // if
		return is_singular() ? get_post( get_queried_object_id() ) : null;
	} // find()

	/**
	 * Item IDs in the innermost loop that holds this item.
	 *
	 * @param int $post_id Item ID.
	 * @return int[]
	 */
	public static function siblings( int $post_id ): array {
		foreach ( array_reverse( self::$loops ) as $ids ) {
			if ( in_array( $post_id, $ids, true ) ) {
				return $ids;
			} // if
		} // foreach
		return array( $post_id );
	} // siblings()

	/**
	 * Whether the content filter is now running for the page being viewed.
	 *
	 * @return bool
	 */
	public static function isMainContent(): bool {
		return is_singular() && in_the_loop() && is_main_query() && get_the_ID() === get_queried_object_id()
			&& ! is_feed() && ! is_embed() && ! doing_filter( 'get_the_excerpt' ) && self::isLastPage();
	} // isMainContent()

	/**
	 * Whether this is the last page of a paginated item.
	 *
	 * @return bool
	 */
	private static function isLastPage(): bool {
		global $page, $numpages;
		return (int) $numpages <= 1 || (int) $page >= (int) $numpages;
	} // isLastPage()
} // class CurrentItem
