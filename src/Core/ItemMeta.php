<?php
/**
 * Registration of item overrides.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Stores item overrides, and stops people changing the author of others' work.
 */
final class ItemMeta {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function start(): void {
		add_action( 'init', array( self::class, 'register' ), 99 );
		add_filter( 'update_post_metadata', array( self::class, 'guardAuthors' ), 10, 4 );
		add_filter( 'add_post_metadata', array( self::class, 'guardAuthors' ), 10, 4 );
	} // start()

	/**
	 * Register the meta key for each eligible type.
	 *
	 * @return void
	 */
	public static function register(): void {
		foreach ( Types::eligible() as $type ) {
			register_post_meta(
				$type,
				Settings::ITEM_KEY,
				array(
					'type'              => 'object',
					'single'            => true,
					'default'           => array(),
					'sanitize_callback' => array( Settings::class, 'cleanItem' ),
					'auth_callback'     => array( self::class, 'mayEdit' ),
					'show_in_rest'      => array(
						'schema' => array(
							'type'                 => 'object',
							'context'              => array( 'edit' ),
							'additionalProperties' => true,
							'properties'           => array(
								'authors' => array(
									'type'  => 'array',
									'items' => array( 'type' => 'integer' ),
								),
							),
						),
					),
				)
			);
		} // foreach
	} // register()

	/**
	 * Meta permission: the person can edit the item.
	 *
	 * @param mixed $allowed Default answer.
	 * @param mixed $key     Meta key.
	 * @param mixed $post_id Item ID.
	 * @return bool
	 */
	public static function mayEdit( mixed $allowed, mixed $key = '', mixed $post_id = 0 ): bool {
		unset( $allowed, $key );
		$post_id = is_scalar( $post_id ) ? absint( $post_id ) : 0;
		return $post_id > 0 && current_user_can( 'edit_post', $post_id );
	} // mayEdit()

	/**
	 * Keep the stored author override when the person may not edit others' items.
	 *
	 * Core applies the same limit to its own author field.
	 *
	 * @param mixed $check   Null to continue with the normal save.
	 * @param mixed $post_id Item ID.
	 * @param mixed $key     Meta key.
	 * @param mixed $value   Cleaned value.
	 * @return mixed
	 */
	public static function guardAuthors( mixed $check, mixed $post_id = 0, mixed $key = '', mixed $value = null ): mixed {
		$post_id = is_scalar( $post_id ) ? absint( $post_id ) : 0;
		if ( null !== $check || Settings::ITEM_KEY !== $key || 0 === $post_id || ! is_user_logged_in() ) {
			return $check;
		} // if
		$type = get_post_type_object( (string) get_post_type( $post_id ) );
		if ( null === $type || current_user_can( $type->cap->edit_others_posts ) ) {
			return $check;
		} // if
		$value  = is_array( $value ) ? $value : array();
		$stored = Settings::item( $post_id )['authors'] ?? null;
		if ( ( $value['authors'] ?? null ) === $stored ) {
			return $check;
		} // if
		unset( $value['authors'] );
		if ( null !== $stored ) {
			$value['authors'] = $stored;
		} // if
		// The author part now matches, so this second pass goes straight through.
		return false !== update_post_meta( $post_id, $key, wp_slash( $value ) );
	} // guardAuthors()
} // class ItemMeta
