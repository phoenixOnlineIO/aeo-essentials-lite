<?php
/**
 * Our own page data.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Graph;

use phx\AeoEssentials\Authors\Byline;
use phx\AeoEssentials\Authors\Resolver;
use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Core\Text;
use phx\AeoEssentials\Core\Visibility;
use WP_Post;
use WP_Post_Type;
use WP_Term;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Describes the current page when no other plugin does. Facts we lack are left out.
 */
final class Builder {

	/**
	 * Nodes for the current page.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function nodes(): array {
		if ( is_feed() || is_embed() || is_preview() || is_404() || is_search() ) {
			return array();
		} // if
		if ( is_singular() ) {
			$post = get_queried_object();
			return $post instanceof WP_Post && Visibility::isPublic( $post ) ? self::item( $post ) : array();
		} // if
		return is_author() ? self::profile() : self::collection();
	} // nodes()

	/**
	 * ID of the page node we would print for an item.
	 *
	 * @param WP_Post $post Item.
	 * @return string
	 */
	public static function pageId( WP_Post $post ): string {
		return get_permalink( $post ) . '#phx-webpage';
	} // pageId()

	/**
	 * A single item: the page, then what it is about.
	 *
	 * @param WP_Post $post Item.
	 * @return array<int,array<string,mixed>>
	 */
	private static function item( WP_Post $post ): array {
		$url      = (string) get_permalink( $post );
		$shared   = array(
			'url'           => $url,
			'datePublished' => get_post_time( DATE_W3C, true, $post ),
			'dateModified'  => get_post_modified_time( DATE_W3C, true, $post ),
			'inLanguage'    => get_bloginfo( 'language' ),
		);
		$title    = Text::line( html_entity_decode( wp_strip_all_tags( get_the_title( $post ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		$is_front = is_front_page();
		$page     = array(
			'@type' => $is_front ? 'WebPage' : Settings::forItem( 'page_type', $post ),
			'@id'   => self::pageId( $post ),
			'name'  => $title,
		) + $shared;
		$entity   = $is_front ? 'none' : self::entity( $post );
		$people   = ! $is_front && 'include' === Settings::forItem( 'author_data', $post ) && 'other' !== $entity ? self::people( $post, 'none' === $entity ) : array();
		$author   = array_map( static fn( array $person ): array => array( '@id' => $person['@id'] ), $people );
		if ( in_array( $entity, array( 'none', 'other' ), true ) ) {
			return self::clean( array_merge( array( $page + array( 'author' => $author ) ), $people ) );
		} // if
		$article            = array(
			'@type'            => $entity,
			'@id'              => $url . '#phx-article',
			'headline'         => $title,
			'mainEntityOfPage' => array( '@id' => $page['@id'] ),
			'image'            => Person::image( (int) get_post_thumbnail_id( $post ) ),
			'author'           => $author,
		) + $shared;
		$page['mainEntity'] = array( '@id' => $article['@id'] );
		return self::clean( array_merge( array( $page, $article ), $people ) );
	} // item()

	/**
	 * What an item is.
	 *
	 * @param WP_Post $post Item.
	 * @return string One of the allowed entity values.
	 */
	private static function entity( WP_Post $post ): string {
		$entity = Settings::forItem( 'entity', $post );

		/**
		 * Filters what an item is, as a value allowed in the settings.
		 *
		 * @param string  $entity For example BlogPosting, none or other.
		 * @param WP_Post $post   Item.
		 */
		return Settings::valid( 'entity', apply_filters( 'phx_aeo_essentials_type_map', $entity, $post ) ) ?? 'none';
	} // entity()

	/**
	 * Author nodes, only with a visible byline.
	 *
	 * @param WP_Post $post      Item.
	 * @param bool    $is_page   Whether the author would describe the page itself. Then an administrator must confirm the byline.
	 * @return array<int,array<string,mixed>>
	 */
	private static function people( WP_Post $post, bool $is_page ): array {
		if ( ! Byline::isVisible( $post ) || ( $is_page && ! Settings::hasByline( $post->post_type ) ) ) {
			return array();
		} // if
		return array_map( array( Person::class, 'node' ), Resolver::forItem( $post ) );
	} // people()

	/**
	 * An author's own page.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function profile(): array {
		$user = get_queried_object();
		if ( ! $user instanceof WP_User ) {
			return array();
		} // if
		$author = Resolver::forUser( $user->ID );
		if ( null === $author ) {
			return array();
		} // if
		$url    = self::paged( get_author_posts_url( $user->ID, $user->user_nicename ) );
		$person = Person::node( $author );
		return self::clean(
			array(
				array(
					'@type'      => 'ProfilePage',
					'@id'        => $url . '#phx-webpage',
					'url'        => $url,
					'name'       => $author['name'],
					'inLanguage' => get_bloginfo( 'language' ),
					'mainEntity' => array( '@id' => $person['@id'] ),
				),
				$person,
			)
		);
	} // profile()

	/**
	 * A list of items.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	private static function collection(): array {
		$object = get_queried_object();
		$url    = '';
		$name   = '';
		if ( is_home() ) {
			$url  = $object instanceof WP_Post ? get_permalink( $object ) : home_url( '/' );
			$name = $object instanceof WP_Post ? get_the_title( $object ) : get_bloginfo( 'name' );
		} elseif ( $object instanceof WP_Term ) {
			$url  = get_term_link( $object );
			$name = $object->name;
		} elseif ( $object instanceof WP_Post_Type ) {
			$url  = get_post_type_archive_link( $object->name );
			$name = $object->labels->name ?? '';
		} elseif ( is_date() ) {
			$year  = (int) get_query_var( 'year' );
			$month = (int) get_query_var( 'monthnum' );
			$url   = is_day() ? get_day_link( $year, $month, (int) get_query_var( 'day' ) ) : ( is_month() ? get_month_link( $year, $month ) : get_year_link( $year ) );
			$name  = wp_strip_all_tags( get_the_archive_title() );
		} // if
		if ( ! is_string( $url ) || '' === $url ) {
			return array();
		} // if
		$url = self::paged( $url );
		return self::clean(
			array(
				array(
					'@type'      => 'CollectionPage',
					'@id'        => $url . '#phx-webpage',
					'url'        => $url,
					'name'       => Text::line( html_entity_decode( wp_strip_all_tags( (string) $name ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ),
					'inLanguage' => get_bloginfo( 'language' ),
				),
			)
		);
	} // collection()

	/**
	 * Address of the current page of a list.
	 *
	 * @param string $url Address of the first page.
	 * @return string
	 */
	private static function paged( string $url ): string {
		global $wp_rewrite;
		$page = (int) get_query_var( 'paged' );
		if ( $page < 2 ) {
			return $url;
		} // if
		if ( ! $wp_rewrite->using_permalinks() || str_contains( $url, '?' ) ) {
			return add_query_arg( 'paged', $page, $url );
		} // if
		return user_trailingslashit( trailingslashit( $url ) . $wp_rewrite->pagination_base . '/' . $page, 'paged' );
	} // paged()

	/**
	 * Remove missing facts.
	 *
	 * @param array<int,array<string,mixed>> $nodes Nodes.
	 * @return array<int,array<string,mixed>>
	 */
	private static function clean( array $nodes ): array {
		return array_map( static fn( array $node ): array => array_filter( $node, static fn( $value ): bool => ! in_array( $value, array( '', array(), false, null ), true ) ), $nodes );
	} // clean()
} // class Builder
