<?php
/**
 * Fills gaps in another plugin's data.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Graph;

use phx\AeoEssentials\Authors\Byline;
use phx\AeoEssentials\Authors\Resolver;
use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Core\Visibility;
use WP_Post;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Adds only absent author facts. Never changes a value, and never adds a second person.
 */
final class Enricher {

	private const ARTICLES = array( 'Article', 'BlogPosting', 'NewsArticle', 'TechArticle', 'Report', 'ScholarlyArticle', 'SocialMediaPosting' );
	private const PAGES    = array( 'WebPage', 'AboutPage', 'ContactPage', 'ProfilePage', 'CollectionPage', 'FAQPage', 'ItemPage' );

	/**
	 * ID of the page node another plugin printed on this request.
	 *
	 * @var string
	 */
	private static string $page_id = '';

	/**
	 * Hook registration. A filter that never runs costs nothing.
	 *
	 * @return void
	 */
	public static function start(): void {
		add_filter( 'wpseo_schema_graph', array( self::class, 'enrich' ), 99 );
		// Rank Math rearranges its own nodes at 99.
		add_filter( 'rank_math/json_ld', array( self::class, 'enrich' ), 199 );
		add_filter( 'aioseo_schema_output', array( self::class, 'enrich' ), 99 );
	} // start()

	/**
	 * ID of the other plugin's page node, if it has printed.
	 *
	 * @return string
	 */
	public static function pageId(): string {
		return self::$page_id;
	} // pageId()

	/**
	 * Fill author gaps in a finished graph.
	 *
	 * @param mixed $graph Nodes, with any keys.
	 * @return mixed The same nodes in the same order.
	 */
	public static function enrich( mixed $graph ): mixed {
		if ( ! is_array( $graph ) || is_preview() ) {
			return $graph;
		} // if
		foreach ( $graph as $node ) {
			if ( self::isType( $node, self::PAGES ) && is_string( $node['@id'] ?? null ) ) {
				self::$page_id = $node['@id'];
				break;
			} // if
		} // foreach
		if ( Owner::ADAPT !== Owner::find()['mode'] ) {
			return $graph;
		} // if
		$object = get_queried_object();
		if ( is_author() && $object instanceof WP_User ) {
			$author = Resolver::forUser( $object->ID );
			return null === $author ? $graph : self::fill( $graph, array( $author ) );
		} // if
		if ( ! is_singular() || ! $object instanceof WP_Post || is_front_page() || ! Visibility::isPublic( $object ) ) {
			return $graph;
		} // if
		if ( 'include' !== Settings::forItem( 'author_data', $object ) || 'other' === Settings::forItem( 'entity', $object ) || ! Byline::isVisible( $object ) ) {
			return $graph;
		} // if
		$authors = Resolver::forItem( $object );
		return self::link( self::fill( $graph, $authors ), $authors );
	} // enrich()

	/**
	 * Add missing facts to people already in the graph.
	 *
	 * @param array<int|string,mixed>                                                                               $graph   Nodes.
	 * @param array<int,array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]}> $authors Public records.
	 * @return array<int|string,mixed>
	 */
	private static function fill( array $graph, array $authors ): array {
		foreach ( $authors as $author ) {
			$key = self::findPerson( $graph, $author['name'] );
			if ( null === $key ) {
				continue;
			} // if
			foreach ( self::safe( Person::facts( $author ) ) as $name => $value ) {
				if ( in_array( $graph[ $key ][ $name ] ?? null, array( null, '', array() ), true ) ) {
					$graph[ $key ][ $name ] = $value;
				} // if
			} // foreach
		} // foreach
		return $graph;
	} // fill()

	/**
	 * Give an article an author if it has none.
	 *
	 * @param array<int|string,mixed>                                                                               $graph   Nodes.
	 * @param array<int,array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]}> $authors Public records.
	 * @return array<int|string,mixed>
	 */
	private static function link( array $graph, array $authors ): array {
		foreach ( $graph as $key => $node ) {
			if ( array() === $authors || ! self::isType( $node, self::ARTICLES ) || ! in_array( $node['author'] ?? null, array( null, '', array() ), true ) ) {
				continue;
			} // if
			$links = array();
			foreach ( $authors as $author ) {
				$person  = self::findPerson( $graph, $author['name'] );
				$links[] = null !== $person && is_string( $graph[ $person ]['@id'] ?? null ) ? array( '@id' => $graph[ $person ]['@id'] ) : self::safe( Person::node( $author ) );
			} // foreach
			$graph[ $key ]['author'] = 1 === count( $links ) ? $links[0] : $links;
		} // foreach
		return $graph;
	} // link()

	/**
	 * The one person with this name. Two with the same name is too uncertain.
	 *
	 * @param array<int|string,mixed> $graph Nodes.
	 * @param string                  $name  Author name.
	 * @return int|string|null
	 */
	private static function findPerson( array $graph, string $name ): int|string|null {
		$found = array();
		foreach ( $graph as $key => $node ) {
			if ( self::isType( $node, array( 'Person' ) ) && is_string( $node['name'] ?? null ) && self::same( $node['name'], $name ) ) {
				$found[] = $key;
			} // if
		} // foreach
		return 1 === count( $found ) ? $found[0] : null;
	} // findPerson()

	/**
	 * Whether two names are the same once entities and spacing are ignored.
	 *
	 * @param string $first  A name.
	 * @param string $second Another name.
	 * @return bool
	 */
	private static function same( string $first, string $second ): bool {
		$plain = static fn( string $text ): string => trim( (string) preg_replace( '/\s+/u', ' ', html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		return $plain( $first ) === $plain( $second );
	} // same()

	/**
	 * Whether a node has one of these types.
	 *
	 * @param mixed    $node  Node.
	 * @param string[] $types Type names.
	 * @return bool
	 */
	private static function isType( mixed $node, array $types ): bool {
		return is_array( $node ) && array() !== array_intersect( $types, array_filter( (array) ( $node['@type'] ?? array() ), 'is_string' ) );
	} // isType()

	/**
	 * Plain text without angle brackets, because another plugin does the encoding.
	 *
	 * @param array<string,mixed> $values Values.
	 * @return array<string,mixed>
	 */
	private static function safe( array $values ): array {
		return map_deep( $values, static fn( $value ) => is_string( $value ) ? str_replace( array( '<', '>' ), '', $value ) : $value );
	} // safe()
} // class Enricher
