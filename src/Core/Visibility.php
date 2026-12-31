<?php
/**
 * The one check every public output passes.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Core;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Decides whether an item's facts may be shown to the current visitor.
 */
final class Visibility {

	/**
	 * Whether anyone may see the item.
	 *
	 * @param WP_Post $post Item.
	 * @return bool
	 */
	public static function isPublic( WP_Post $post ): bool {
		return Types::isEligible( $post->post_type ) && is_post_publicly_viewable( $post ) && ! post_password_required( $post ) && self::allowed( $post );
	} // isPublic()

	/**
	 * Whether the current visitor may see the item's facts here.
	 *
	 * Unpublished items show only to people who can edit them, and only as the page being
	 * viewed or inside the editor. They never appear as a block on another page.
	 *
	 * @param WP_Post $post Item.
	 * @return bool
	 */
	public static function canShow( WP_Post $post ): bool {
		if ( self::isPublic( $post ) ) {
			return true;
		} // if
		if ( ! Types::isEligible( $post->post_type ) || post_password_required( $post ) || 'trash' === $post->post_status ) {
			return false;
		} // if
		$is_here = ( is_singular() && get_queried_object_id() === $post->ID ) || wp_is_serving_rest_request();
		return $is_here && current_user_can( 'edit_post', $post->ID ) && self::allowed( $post );
	} // canShow()

	/**
	 * Let membership plugins hide an item. A filter can only restrict, never reveal.
	 *
	 * @param WP_Post $post Item.
	 * @return bool
	 */
	private static function allowed( WP_Post $post ): bool {
		/**
		 * Filters whether an otherwise visible item's facts may be shown.
		 *
		 * @param bool    $allowed Return false to hide.
		 * @param WP_Post $post    Item.
		 */
		return true === apply_filters( 'phx_aeo_essentials_can_show', true, $post );
	} // allowed()
} // class Visibility
