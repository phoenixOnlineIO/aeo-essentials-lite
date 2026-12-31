<?php
/**
 * Content types this plugin works with.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Public content types, without attachments.
 */
final class Types {

	/**
	 * Names of the eligible types.
	 *
	 * @return string[]
	 */
	public static function eligible(): array {
		$types = array_filter( get_post_types(), 'is_post_type_viewable' );
		unset( $types['attachment'] );
		return array_values( $types );
	} // eligible()

	/**
	 * Whether a type is eligible.
	 *
	 * @param string $type Post type name.
	 * @return bool
	 */
	public static function isEligible( string $type ): bool {
		return 'attachment' !== $type && is_post_type_viewable( $type );
	} // isEligible()
} // class Types
