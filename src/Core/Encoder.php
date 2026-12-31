<?php
/**
 * JSON-LD encoding.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Turns facts into a script element, or nothing if that cannot be done safely.
 */
final class Encoder {

	private const MARK = 'data-phx-aeo-essentials';

	/**
	 * Encode a node as a JSON-LD script.
	 *
	 * @param array<string,mixed> $node Plain values, never markup.
	 * @return string
	 */
	public static function script( array $node ): string {
		$json = wp_json_encode( array( '@context' => 'https://schema.org' ) + $node, JSON_HEX_TAG | JSON_HEX_AMP );
		if ( ! is_string( $json ) ) {
			return '';
		} // if
		// Brackets inside strings only: the structural ones must stay.
		$json = preg_replace_callback(
			'/"(?:[^"\\\\]++|\\\\.)*+"/s',
			static fn( array $found ): string => strtr(
				$found[0],
				array(
					'[' => '\u005B',
					']' => '\u005D',
				)
			),
			$json
		);
		if ( ! is_string( $json ) || null === json_decode( $json ) ) {
			return '';
		} // if
		return '<script type="application/ld+json" ' . self::MARK . '>' . $json . '</script>';
	} // script()

	/**
	 * Remove our whole script before WordPress filters HTML.
	 *
	 * WordPress 7.0 and 7.1 drop the tag but keep its contents, which would show readers raw code.
	 *
	 * @param mixed $html Content about to be filtered.
	 * @return mixed
	 */
	public static function guard( mixed $html ): mixed {
		if ( ! is_string( $html ) || ! str_contains( $html, self::MARK ) ) {
			return $html;
		} // if
		return preg_replace( '~<script type="application/ld\+json" ' . self::MARK . '[^>]*>[^<]*</script>~', '', $html ) ?? $html;
	} // guard()
} // class Encoder
