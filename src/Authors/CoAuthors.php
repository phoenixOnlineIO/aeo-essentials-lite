<?php
/**
 * Guest and multiple authors.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Authors;

use WP_Post;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Reads authors from Co-Authors Plus or PublishPress Authors.
 */
final class CoAuthors {

	/**
	 * Authors set by a co-author plugin, or null when none is active.
	 *
	 * @param WP_Post $post Item.
	 * @return array<int,int|array<string,mixed>>|null User IDs, or guest records.
	 */
	public static function forItem( WP_Post $post ): ?array {
		if ( function_exists( 'get_coauthors' ) ) {
			$found = get_coauthors( $post->ID );
		} elseif ( function_exists( 'publishpress_authors_get_post_authors' ) ) {
			$found = publishpress_authors_get_post_authors( $post );
		} else {
			return null;
		} // if
		$authors = array();
		foreach ( is_array( $found ) ? $found : array() as $author ) {
			if ( $author instanceof WP_User ) {
				$authors[] = (int) $author->ID;
			} elseif ( is_object( $author ) ) {
				$authors[] = self::guest( $author );
			} // if
		} // foreach
		return array_values( array_filter( $authors ) );
	} // forItem()

	/**
	 * A linked user's ID, or a guest's public details.
	 *
	 * @param object $author Author object from the co-author plugin.
	 * @return int|array<string,mixed>
	 */
	private static function guest( object $author ): int|array {
		if ( isset( $author->user_id ) && (int) $author->user_id > 0 ) {
			return (int) $author->user_id;
		} // if
		if ( isset( $author->linked_account ) && is_string( $author->linked_account ) && '' !== $author->linked_account ) {
			$user = get_user_by( 'login', $author->linked_account );
			if ( $user instanceof WP_User ) {
				return $user->ID;
			} // if
		} // if
		$is_cap = isset( $author->type ) && 'guest-author' === $author->type;
		$id     = (int) ( $is_cap ? ( $author->ID ?? 0 ) : ( $author->term_id ?? 0 ) );
		$link   = $is_cap ? get_author_posts_url( $id, (string) ( $author->user_nicename ?? '' ) ) : ( $author->link ?? '' );
		return array(
			'source' => ( $is_cap ? 'cap:' : 'ppa:' ) . $id,
			'name'   => $author->display_name ?? '',
			'bio'    => $author->description ?? '',
			'url'    => $link,
			'image'  => $is_cap ? (int) get_post_thumbnail_id( $id ) : 0,
		);
	} // guest()
} // class CoAuthors
