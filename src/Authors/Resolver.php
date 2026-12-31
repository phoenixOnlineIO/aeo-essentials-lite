<?php
/**
 * Who wrote an item.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Authors;

use phx\AeoEssentials\Core\CurrentItem;
use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Core\Text;
use phx\AeoEssentials\Core\Visibility;
use WP_Post;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Returns public author records. Reads by ID and never changes query state.
 */
final class Resolver {

	/**
	 * Items whose authors are already loaded in this request.
	 *
	 * @var array<string,bool>
	 */
	private static array $primed = array();

	/**
	 * Ordered public records: item override, then co-author plugin, then post author.
	 *
	 * @param WP_Post $post Item.
	 * @return array<int,array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]}>
	 */
	public static function forItem( WP_Post $post ): array {
		self::prime( $post );
		$records = array();
		foreach ( self::authors( $post ) as $author ) {
			$records[] = is_int( $author ) ? self::user( $author ) : $author;
		} // foreach

		$records = self::filtered( array_values( array_filter( $records ) ), $post );
		return array_values( array_filter( array_map( array( self::class, 'clean' ), is_array( $records ) ? $records : array() ) ) );
	} // forItem()

	/**
	 * Let other plugins change the records. What comes back is untrusted.
	 *
	 * @param array<int,array<string,mixed>> $records Ordered records.
	 * @param WP_Post                        $post    Item.
	 * @return mixed
	 */
	private static function filtered( array $records, WP_Post $post ): mixed {
		/**
		 * Filters the public author records of an item.
		 *
		 * @param array<int,array<string,mixed>> $records Ordered records.
		 * @param WP_Post                        $post    Item.
		 */
		return apply_filters( 'phx_aeo_essentials_author_records', $records, $post );
	} // filtered()

	/**
	 * Public record of one user, for their own page.
	 *
	 * @param int $user_id User ID.
	 * @return array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]}|null
	 */
	public static function forUser( int $user_id ): ?array {
		return self::clean( self::user( $user_id ) );
	} // forUser()

	/**
	 * User IDs and guest records for an item.
	 *
	 * @param WP_Post $post Item.
	 * @return array<int,int|array<string,mixed>>
	 */
	private static function authors( WP_Post $post ): array {
		$chosen = Settings::item( $post->ID )['authors'] ?? array();
		$chosen = array_values( array_filter( array_map( 'absint', is_array( $chosen ) ? $chosen : array() ), static fn( int $id ): bool => false !== get_userdata( $id ) ) );
		if ( array() !== $chosen ) {
			return $chosen;
		} // if
		if ( ! post_type_supports( $post->post_type, 'author' ) ) {
			return array();
		} // if
		$co_authors = CoAuthors::forItem( $post );
		return null !== $co_authors && array() !== $co_authors ? $co_authors : array( (int) $post->post_author );
	} // authors()

	/**
	 * Public record of a WordPress user. Only these fields ever leave the account.
	 *
	 * @param int $user_id User ID.
	 * @return array<string,mixed>|null
	 */
	private static function user( int $user_id ): ?array {
		$user = get_userdata( $user_id );
		if ( ! $user instanceof WP_User || false !== is_email( $user->display_name ) ) {
			return null;
		} // if
		$profile = Profile::get( $user_id );
		return array(
			'source' => 'user:' . $user_id,
			'name'   => $user->display_name,
			'bio'    => '' !== $profile['bio'] ? $profile['bio'] : $user->description,
			'job'    => $profile['job'],
			'url'    => self::destination( $user, $profile ),
			'image'  => $profile['image'],
			'links'  => $profile['links'],
		);
	} // user()

	/**
	 * Where the author's name links to, or an empty string.
	 *
	 * @param WP_User             $user    User.
	 * @param array<string,mixed> $profile Profile fields.
	 * @return string
	 */
	private static function destination( WP_User $user, array $profile ): string {
		if ( 'url' === $profile['dest'] ) {
			return $profile['url'];
		} // if
		if ( 'page' === $profile['dest'] ) {
			$page = $profile['page'] > 0 ? get_post( $profile['page'] ) : null;
			return $page instanceof WP_Post && Visibility::isPublic( $page ) ? (string) get_permalink( $page ) : '';
		} // if
		return 'archive' === $profile['dest'] && self::archivesOn() ? get_author_posts_url( $user->ID, $user->user_nicename ) : '';
	} // destination()

	/**
	 * Whether author archives work, as far as Yoast and Rank Math settings tell us.
	 *
	 * @return bool
	 */
	private static function archivesOn(): bool {
		$off = false;
		if ( defined( 'WPSEO_VERSION' ) ) {
			$titles = get_option( 'wpseo_titles' );
			$off    = is_array( $titles ) && true === (bool) ( $titles['disable-author'] ?? false );
		} elseif ( defined( 'RANK_MATH_VERSION' ) ) {
			$titles = get_option( 'rank-math-options-titles' );
			$off    = is_array( $titles ) && 'on' === ( $titles['disable_author_archives'] ?? '' );
		} // if

		/**
		 * Filters whether author archives exist, for themes or plugins that remove them.
		 *
		 * @param bool $exist Whether they exist.
		 */
		return true === apply_filters( 'phx_aeo_essentials_author_archives', ! $off );
	} // archivesOn()

	/**
	 * Keep only the public fields, cleaned again.
	 *
	 * @param mixed $record Record.
	 * @return array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]}|null
	 */
	private static function clean( mixed $record ): ?array {
		$record = is_array( $record ) ? $record : array();
		$name   = Text::line( $record['name'] ?? '' );
		if ( '' === $name ) {
			return null;
		} // if
		$fields = Profile::clean( $record );
		return array(
			'source' => Text::line( $record['source'] ?? '' ),
			'name'   => $name,
			'bio'    => $fields['bio'],
			'job'    => $fields['job'],
			'url'    => $fields['url'],
			'image'  => $fields['image'],
			'links'  => $fields['links'],
		);
	} // clean()

	/**
	 * Load the authors, pages and photos of a whole loop at once.
	 *
	 * @param WP_Post $post Item now being rendered.
	 * @return void
	 */
	private static function prime( WP_Post $post ): void {
		$site = get_current_blog_id() . ':';
		if ( isset( self::$primed[ $site . $post->ID ] ) ) {
			return;
		} // if
		$user_ids = array();
		foreach ( CurrentItem::siblings( $post->ID ) as $id ) {
			self::$primed[ $site . $id ] = true;
			$item                        = get_post( $id );
			$chosen                      = Settings::item( $id )['authors'] ?? array();
			$user_ids                    = array_merge( $user_ids, is_array( $chosen ) ? array_map( 'absint', $chosen ) : array(), array( $item instanceof WP_Post ? (int) $item->post_author : 0 ) );
		} // foreach
		$user_ids = array_values( array_unique( array_filter( $user_ids ) ) );
		cache_users( $user_ids );
		$post_ids = array();
		foreach ( $user_ids as $user_id ) {
			$profile    = Profile::get( $user_id );
			$post_ids[] = $profile['image'];
			$post_ids[] = 'page' === $profile['dest'] ? $profile['page'] : 0;
		} // foreach
		// Page addresses include their parents, so load those too, one level at a time.
		for ( $level = 0; $level < 3; $level++ ) {
			$post_ids = array_values( array_unique( array_filter( $post_ids ) ) );
			if ( array() === $post_ids ) {
				return;
			} // if
			_prime_post_caches( $post_ids, false, true );
			$post_ids = array_map( static fn( int $id ): int => (int) ( get_post( $id )->post_parent ?? 0 ), $post_ids );
		} // for
	} // prime()
} // class Resolver
