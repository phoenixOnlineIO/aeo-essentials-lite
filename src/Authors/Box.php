<?php
/**
 * The author box.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Authors;

use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Core\Text;
use phx\AeoEssentials\Core\Visibility;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Used by the automatic placement, block, shortcode and PHP call.
 */
final class Box {

	/**
	 * Author box HTML, or an empty string.
	 *
	 * @param WP_Post|null $post Item.
	 * @return string
	 */
	public static function render( ?WP_Post $post ): string {
		if ( ! $post instanceof WP_Post || ! Settings::isOn( 'authors' ) || ! Visibility::canShow( $post ) ) {
			return '';
		} // if
		$authors = Resolver::forItem( $post );
		if ( array() === $authors ) {
			return '';
		} // if
		Byline::noteBox( $post->ID );
		wp_enqueue_style( 'phx-aeo-essentials' );
		$label = _n( 'About the author', 'About the authors', count( $authors ), 'aeo-essentials' );
		$html  = sprintf( '<aside class="phx-aeo-author" %s aria-label="%s">', self::marker( $post->ID ), Text::escape( $label ) );
		foreach ( $authors as $author ) {
			$html .= self::person( $author );
		} // foreach
		return $html . '</aside>';
	} // render()

	/**
	 * Attribute that identifies a rendered box in finished HTML.
	 *
	 * @param int $post_id Item ID.
	 * @return string
	 */
	public static function marker( int $post_id ): string {
		return 'data-phx-aeo-author="' . $post_id . '"';
	} // marker()

	/**
	 * One author.
	 *
	 * @param array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]} $author Public record.
	 * @return string
	 */
	private static function person( array $author ): string {
		$name = Text::escape( $author['name'] );
		if ( '' !== $author['url'] ) {
			$name = sprintf( '<a href="%s">%s</a>', Text::protect( esc_url( $author['url'] ) ), $name );
		} // if
		// The name sits beside the photo, so the photo needs no description of its own.
		$photo = $author['image'] > 0 ? wp_get_attachment_image(
			$author['image'],
			array( 96, 96 ),
			false,
			array(
				'class' => 'phx-aeo-author__photo',
				'alt'   => '',
			)
		) : '';
		$html  = '<div class="phx-aeo-author__person">' . $photo . '<div class="phx-aeo-author__text"><p class="phx-aeo-author__name">' . $name . '</p>';
		if ( '' !== $author['job'] ) {
			$html .= '<p class="phx-aeo-author__job">' . Text::escape( $author['job'] ) . '</p>';
		} // if
		if ( '' !== $author['bio'] ) {
			$html .= '<p class="phx-aeo-author__bio">' . Text::protect( $author['bio'] ) . '</p>';
		} // if
		if ( array() !== $author['links'] ) {
			$html .= '<ul class="phx-aeo-author__links">';
			foreach ( $author['links'] as $link ) {
				$host  = (string) preg_replace( '/^www\./i', '', (string) wp_parse_url( $link, PHP_URL_HOST ) );
				$html .= sprintf(
					'<li><a href="%s">%s<span class="screen-reader-text"> %s</span></a></li>',
					Text::protect( esc_url( $link ) ),
					Text::escape( $host ),
					/* translators: %s: author name. */
					Text::escape( sprintf( __( 'profile of %s', 'aeo-essentials' ), $author['name'] ) )
				);
			} // foreach
			$html .= '</ul>';
		} // if
		return $html . '</div></div>';
	} // person()
} // class Box
