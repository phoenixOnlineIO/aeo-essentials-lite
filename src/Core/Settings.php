<?php
/**
 * Site settings and inheritance.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Core;

use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * One autoloaded option. An item setting beats its type, and the type beats the site.
 */
final class Settings {

	public const OPTION   = 'phx_aeo_essentials_settings';
	public const ITEM_KEY = '_phx_aeo_essentials_item';

	/**
	 * Inheritable settings and their allowed values. The first is the site default.
	 */
	public const CHOICES = array(
		'author_box'    => array( 'show', 'hide' ),
		'faq_placement' => array( 'auto', 'manual', 'none' ),
		'author_data'   => array( 'include', 'omit' ),
		'entity'        => array( 'none', 'BlogPosting', 'Article', 'NewsArticle', 'TechArticle', 'Report', 'CreativeWork', 'other' ),
		'page_type'     => array( 'WebPage', 'AboutPage', 'ContactPage' ),
	);

	/**
	 * Built-in defaults for one type.
	 */
	private const TYPE_DEFAULTS = array(
		'page' => array( 'author_box' => 'hide' ),
		'post' => array( 'entity' => 'BlogPosting' ),
	);

	/**
	 * All stored settings, including fields from newer versions.
	 *
	 * @return array<string,mixed>
	 */
	public static function all(): array {
		$all = get_option( self::OPTION );
		return is_array( $all ) ? $all : array();
	} // all()

	/**
	 * Whether a module is on. Every module is off until setup.
	 *
	 * @param string $module Module name: authors, faqs or graph.
	 * @return bool
	 */
	public static function isOn( string $module ): bool {
		$modules = self::all()['modules'] ?? null;
		return is_array( $modules ) && true === ( $modules[ $module ] ?? false );
	} // isOn()

	/**
	 * Whether an administrator confirmed that the theme shows this type's author.
	 *
	 * @param string $type Post type name.
	 * @return bool
	 */
	public static function hasByline( string $type ): bool {
		$types = self::all()['types'] ?? null;
		return is_array( $types ) && true === ( $types[ $type ]['byline'] ?? false );
	} // hasByline()

	/**
	 * Heading printed above the FAQs.
	 *
	 * @return string
	 */
	public static function faqHeading(): string {
		$text = self::all()['faq_heading'] ?? '';
		return is_string( $text ) && '' !== $text ? $text : __( 'Frequently asked questions', 'aeo-essentials' );
	} // faqHeading()

	/**
	 * Value for a type, before any item override.
	 *
	 * @param string $key  Setting name.
	 * @param string $type Post type name.
	 * @return array{value:string,source:string} Source is type or site.
	 */
	public static function forType( string $key, string $type ): array {
		$all   = self::all();
		$types = is_array( $all['types'] ?? null ) ? $all['types'] : array();
		$value = self::valid( $key, $types[ $type ][ $key ] ?? null ) ?? self::TYPE_DEFAULTS[ $type ][ $key ] ?? null;
		if ( null !== $value ) {
			return array(
				'value'  => $value,
				'source' => 'type',
			);
		} // if
		$site = is_array( $all['site'] ?? null ) ? $all['site'] : array();
		return array(
			'value'  => self::valid( $key, $site[ $key ] ?? null ) ?? self::CHOICES[ $key ][0],
			'source' => 'site',
		);
	} // forType()

	/**
	 * Final value for an item.
	 *
	 * @param string  $key  Setting name.
	 * @param WP_Post $post Item.
	 * @return string
	 */
	public static function forItem( string $key, WP_Post $post ): string {
		return self::valid( $key, self::item( $post->ID )[ $key ] ?? null ) ?? self::forType( $key, $post->post_type )['value'];
	} // forItem()

	/**
	 * Overrides stored on an item.
	 *
	 * @param int $post_id Item ID.
	 * @return array<string,mixed>
	 */
	public static function item( int $post_id ): array {
		$item = get_post_meta( $post_id, self::ITEM_KEY, true );
		return is_array( $item ) ? $item : array();
	} // item()

	/**
	 * Clean item overrides. Unknown fields are kept as plain text.
	 *
	 * @param mixed $value Submitted value, or a JSON string from the classic form.
	 * @return array<string,mixed>
	 */
	public static function cleanItem( mixed $value ): array {
		if ( is_string( $value ) ) {
			$value = json_decode( $value, true );
		} // if
		if ( is_object( $value ) ) {
			$value = (array) $value;
		} // if
		if ( ! is_array( $value ) ) {
			return array();
		} // if
		$clean = map_deep( $value, static fn( $part ) => is_string( $part ) ? sanitize_text_field( $part ) : $part );
		foreach ( array_keys( self::CHOICES ) as $key ) {
			if ( null === self::valid( $key, $clean[ $key ] ?? null ) ) {
				unset( $clean[ $key ] );
			} // if
		} // foreach
		$authors = is_array( $clean['authors'] ?? null ) ? array_values( array_unique( array_filter( array_map( 'absint', $clean['authors'] ) ) ) ) : array();
		unset( $clean['authors'] );
		if ( array() !== $authors ) {
			$clean['authors'] = $authors;
		} // if
		return $clean;
	} // cleanItem()

	/**
	 * The value if allowed, otherwise null.
	 *
	 * @param string $key   Setting name.
	 * @param mixed  $value Value to check.
	 * @return string|null
	 */
	public static function valid( string $key, mixed $value ): ?string {
		return is_string( $value ) && in_array( $value, self::CHOICES[ $key ], true ) ? $value : null;
	} // valid()

	/**
	 * Create the option, so that later reads never query for a missing row.
	 *
	 * @return void
	 */
	public static function ensure(): void {
		if ( false === get_option( self::OPTION ) ) {
			add_option( self::OPTION, array( 'data_version' => 1 ), '', true );
		} // if
	} // ensure()
} // class Settings
