<?php
/**
 * FAQ structured data.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Faqs;

use phx\AeoEssentials\Core\Encoder;
use phx\AeoEssentials\Core\Text;
use phx\AeoEssentials\Core\Visibility;
use phx\AeoEssentials\Graph\Module as Graph;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Builds the FAQ script that prints beside the visible FAQ.
 */
final class Markup {

	/**
	 * Blocks from other plugins that output their own FAQ data.
	 */
	private const OTHER_BLOCKS = array( 'yoast/faq-block', 'rank-math/faq-block', 'wpseopress/faq-block' );

	/**
	 * The script for these rows, or nothing where it does not belong.
	 *
	 * @param WP_Post                        $post Item.
	 * @param array<int,array<string,mixed>> $rows Complete rows.
	 * @return string
	 */
	public static function forRows( WP_Post $post, array $rows ): string {
		if ( ! is_singular() || get_queried_object_id() !== $post->ID || is_preview() || is_feed() || is_embed() ) {
			return '';
		} // if
		if ( ! Visibility::isPublic( $post ) || self::hasOtherOwner( $post ) ) {
			return '';
		} // if
		$questions = array();
		foreach ( $rows as $row ) {
			$questions[] = array(
				'@type'          => 'Question',
				'name'           => $row['q'],
				'acceptedAnswer' => array(
					'@type' => 'Answer',
					'text'  => Text::plain( $row['a'] ),
				),
			);
		} // foreach
		$node    = array(
			'@type'      => 'FAQPage',
			'@id'        => get_permalink( $post ) . '#phx-faq',
			'mainEntity' => $questions,
		);
		$page_id = Graph::pageId( $post );
		if ( '' !== $page_id ) {
			$node['isPartOf'] = array( '@id' => $page_id );
		} // if
		return Encoder::script( $node );
	} // forRows()

	/**
	 * Whether the item's content already holds another plugin's FAQ block.
	 *
	 * @param WP_Post $post Item.
	 * @return bool
	 */
	private static function hasOtherOwner( WP_Post $post ): bool {
		foreach ( self::OTHER_BLOCKS as $name ) {
			if ( has_block( $name, $post ) ) {
				return true;
			} // if
		} // foreach
		return false;
	} // hasOtherOwner()
} // class Markup
