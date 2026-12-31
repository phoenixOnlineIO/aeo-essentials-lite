<?php
/**
 * FAQ storage.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Faqs;

use phx\AeoEssentials\Core\ItemMeta;
use phx\AeoEssentials\Core\Text;
use phx\AeoEssentials\Core\Types;

defined( 'ABSPATH' ) || exit;

/**
 * One ordered list of rows per item: a stable ID, a question and an answer.
 */
final class Store {

	public const KEY = '_phx_aeo_essentials_faqs';

	/**
	 * Register the meta key for each eligible type.
	 *
	 * @return void
	 */
	public static function register(): void {
		$text = array( 'type' => 'string' );
		foreach ( Types::eligible() as $type ) {
			register_post_meta(
				$type,
				self::KEY,
				array(
					'type'              => 'array',
					'single'            => true,
					'default'           => array(),
					'revisions_enabled' => post_type_supports( $type, 'revisions' ),
					'sanitize_callback' => array( self::class, 'clean' ),
					'auth_callback'     => array( ItemMeta::class, 'mayEdit' ),
					'show_in_rest'      => array(
						'schema' => array(
							'type'    => 'array',
							'context' => array( 'edit' ),
							'items'   => array(
								'type'                 => 'object',
								'additionalProperties' => true,
								'properties'           => array(
									'id' => $text,
									'q'  => $text,
									'a'  => $text,
								),
							),
						),
					),
				)
			);
		} // foreach
		// Autosaves and revisions skip the cleaner of the item's own type (spike S2).
		register_meta(
			'post',
			self::KEY,
			array(
				'object_subtype'    => 'revision',
				'type'              => 'array',
				'single'            => true,
				'sanitize_callback' => array( self::class, 'clean' ),
				'auth_callback'     => '__return_false',
			)
		);
	} // register()

	/**
	 * Keep every row when WordPress previews an unsaved change.
	 *
	 * Its preview filter returns the list itself, and the metadata reader then takes only the
	 * first entry of any list a filter returns. Wrapping the list once keeps it whole.
	 *
	 * @param mixed $value   Null, unless another filter supplied a value.
	 * @param mixed $post_id Item ID. Unused.
	 * @param mixed $key     Meta key. Other plugins may pass null.
	 * @param mixed $single  Whether one value was asked for.
	 * @return mixed
	 */
	public static function keepPreviewRows( mixed $value, mixed $post_id = 0, mixed $key = '', mixed $single = false ): mixed {
		unset( $post_id );
		if ( self::KEY !== $key || ! $single || ! is_array( $value ) ) {
			return $value;
		} // if
		$is_wrapped = isset( $value[0] ) && is_array( $value[0] ) && array_is_list( $value[0] );
		return $is_wrapped ? $value : array( $value );
	} // keepPreviewRows()

	/**
	 * Clean rows. Drops empty rows, keeps incomplete ones and unknown fields.
	 *
	 * @param mixed $value Rows, or a JSON string from the classic form.
	 * @return array<int,array<string,mixed>>
	 */
	public static function clean( mixed $value ): array {
		if ( is_string( $value ) ) {
			$value = json_decode( $value, true );
		} // if
		$rows = array();
		foreach ( is_array( $value ) ? array_values( $value ) : array() as $index => $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			} // if
			$question = Text::line( $row['q'] ?? '' );
			$answer   = Text::answer( $row['a'] ?? '' );
			if ( '' === $question && '' === $answer ) {
				continue;
			} // if
			$id = is_string( $row['id'] ?? null ) ? sanitize_key( $row['id'] ) : '';
			if ( '' === $id || isset( $rows[ $id ] ) ) {
				$id = 'r' . substr( md5( $index . '|' . $question ), 0, 9 );
			} // if
			unset( $row['id'], $row['q'], $row['a'] );
			$rows[ $id ] = array(
				'id' => $id,
				'q'  => $question,
				'a'  => $answer,
			) + map_deep( $row, static fn( $part ) => is_string( $part ) ? sanitize_text_field( $part ) : $part );
		} // foreach
		return array_values( $rows );
	} // clean()

	/**
	 * Complete rows, cleaned again in case another route stored them.
	 *
	 * @param int $post_id Item ID.
	 * @return array<int,array<string,mixed>>
	 */
	public static function complete( int $post_id ): array {
		$rows = get_post_meta( $post_id, self::KEY, true );
		if ( ! is_array( $rows ) || array() === $rows ) {
			return array();
		} // if
		return array_values( array_filter( self::clean( $rows ), static fn( array $row ): bool => '' !== $row['q'] && '' !== $row['a'] ) );
	} // complete()
} // class Store
