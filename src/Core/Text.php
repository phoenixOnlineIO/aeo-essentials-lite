<?php
/**
 * Cleaning and escaping.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Text helpers shared by every renderer.
 *
 * Square brackets are written as entities because WordPress runs shortcodes over
 * finished block output (spike S1).
 */
final class Text {

	private const BRACKETS = array(
		'[' => '&#091;',
		']' => '&#093;',
	);

	private const INLINE = array(
		'a'      => array( 'href' => true ),
		'strong' => array(),
		'b'      => array(),
		'em'     => array(),
		'i'      => array(),
		'code'   => array(),
		'br'     => array(),
	);

	private const BLOCK = array(
		'p'  => array(),
		'ul' => array(),
		'ol' => array(),
		'li' => array(),
	);

	/**
	 * One line of plain text, kept exactly as typed apart from spacing.
	 *
	 * Markup is not removed: it is text, and is escaped on output.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function line( mixed $value ): string {
		$value = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value, true ) : '';
		return trim( (string) preg_replace( '/[\s\x{00A0}\x{2028}\x{2029}\x00-\x1F\x7F]+/u', ' ', $value ) );
	} // line()

	/**
	 * Clean an FAQ answer.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function answer( mixed $value ): string {
		$html = trim( self::kses( $value, self::INLINE + self::BLOCK ) );
		if ( '' !== $html && 1 !== preg_match( '/<(p|ul|ol)\b/i', $html ) ) {
			$html = trim( wpautop( $html ) );
		} // if
		return '' === self::line( self::plain( $html ) ) ? '' : $html;
	} // answer()

	/**
	 * Clean a short biography. No block elements.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	public static function bio( mixed $value ): string {
		return trim( self::kses( $value, self::INLINE ) );
	} // bio()

	/**
	 * Escape plain text for HTML, showing it exactly as typed.
	 *
	 * @param string $text Plain text.
	 * @return string
	 */
	public static function escape( string $text ): string {
		return strtr( htmlspecialchars( $text, ENT_QUOTES | ENT_SUBSTITUTE | ENT_HTML5, 'UTF-8' ), self::BRACKETS );
	} // escape()

	/**
	 * Protect already cleaned HTML from shortcode processing.
	 *
	 * @param string $html Clean HTML.
	 * @return string
	 */
	public static function protect( string $html ): string {
		return strtr( $html, self::BRACKETS );
	} // protect()

	/**
	 * Plain text with line breaks, for structured data.
	 *
	 * @param string $html Clean HTML.
	 * @return string
	 */
	public static function plain( string $html ): string {
		$text = (string) preg_replace( '~<br\s*/?>\s*|</(?:p|li)>\s*~i', "\n", $html );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
		return trim( (string) preg_replace( array( '/[ \t]*\n[ \t]*/', '/\n{3,}/' ), array( "\n", "\n\n" ), $text ) );
	} // plain()

	/**
	 * Filter HTML against a list of allowed tags.
	 *
	 * @param mixed                            $value   Submitted value.
	 * @param array<string,array<string,bool>> $allowed Allowed tags.
	 * @return string
	 */
	private static function kses( mixed $value, array $allowed ): string {
		$value = is_scalar( $value ) ? wp_check_invalid_utf8( (string) $value, true ) : '';
		// Remove scripts and styles with their contents, not only the tags.
		$value = (string) preg_replace( '@<(script|style)[^>]*?>.*?</\1>@si', '', $value );
		return wp_kses( $value, $allowed, array( 'http', 'https', 'mailto', 'tel' ) );
	} // kses()
} // class Text
