<?php
/**
 * The one FAQ renderer.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Faqs;

use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Core\Text;
use phx\AeoEssentials\Core\Visibility;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Used by the automatic placement, block, shortcode and PHP call.
 */
final class Renderer {

	/**
	 * HTML with its matching script, or an empty string.
	 *
	 * @param WP_Post|null $post Item.
	 * @return string
	 */
	public static function render( ?WP_Post $post ): string {
		if ( ! $post instanceof WP_Post || ! Settings::isOn( 'faqs' ) || ! Visibility::canShow( $post ) || 'none' === Settings::forItem( 'faq_placement', $post ) ) {
			return '';
		} // if
		$rows = Store::complete( $post->ID );
		if ( array() === $rows ) {
			return '';
		} // if
		wp_enqueue_style( 'phx-aeo-essentials' );
		$label = wp_unique_id( 'phx-aeo-faqs-' );
		$html  = sprintf(
			'<section class="phx-aeo-faqs" %s aria-labelledby="%s"><h2 class="phx-aeo-faqs__title" id="%s">%s</h2>',
			self::marker( $post->ID ),
			esc_attr( $label ),
			esc_attr( $label ),
			Text::escape( Settings::faqHeading() )
		);
		foreach ( $rows as $row ) {
			$html .= sprintf( '<div class="phx-aeo-faqs__item"><h3 class="phx-aeo-faqs__question">%s</h3><div class="phx-aeo-faqs__answer">%s</div></div>', Text::escape( $row['q'] ), Text::protect( $row['a'] ) );
		} // foreach
		return $html . '</section>' . Markup::forRows( $post, $rows );
	} // render()

	/**
	 * Attribute that identifies a rendered FAQ in finished HTML.
	 *
	 * @param int $post_id Item ID.
	 * @return string
	 */
	public static function marker( int $post_id ): string {
		return 'data-phx-aeo-faqs="' . $post_id . '"';
	} // marker()
} // class Renderer
