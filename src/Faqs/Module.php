<?php
/**
 * FAQ hooks.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Faqs;

use phx\AeoEssentials\Core\CurrentItem;
use phx\AeoEssentials\Core\Encoder;
use phx\AeoEssentials\Core\Settings;
use WP_Block;
use WP_Post;

defined( 'ABSPATH' ) || exit;

/**
 * Connects FAQs to WordPress.
 */
final class Module {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function start(): void {
		add_action( 'init', array( Store::class, 'register' ), 99 );
		add_action( 'init', array( self::class, 'placements' ) );
		add_filter( 'the_content', array( self::class, 'automatic' ), 20 );
		add_filter( 'get_post_metadata', array( Store::class, 'keepPreviewRows' ), 11, 4 );
		add_filter( 'pre_kses', array( Encoder::class, 'guard' ) );
	} // start()

	/**
	 * Register the shortcode and block.
	 *
	 * @return void
	 */
	public static function placements(): void {
		add_shortcode( 'phx_aeo_essentials_faqs', array( self::class, 'shortcode' ) );
		register_block_type(
			'phx-aeo-essentials/faqs',
			array(
				'api_version'     => 3,
				'title'           => __( 'AEO FAQs', 'aeo-essentials' ),
				'category'        => 'widgets',
				'attributes'      => array(
					'itemId' => array(
						'type'    => 'integer',
						'default' => 0,
					),
				),
				'uses_context'    => array( 'postId' ),
				'supports'        => array( 'html' => false ),
				'render_callback' => static fn( array $attributes, string $content, WP_Block $block ): string => Renderer::render( CurrentItem::find( absint( $attributes['itemId'] ?? 0 ), absint( $block->context['postId'] ?? 0 ) ) ),
			)
		);
	} // placements()

	/**
	 * Shortcode output.
	 *
	 * @param array<string,string>|string $atts Attributes. WordPress passes an empty string when there are none.
	 * @return string
	 */
	public static function shortcode( mixed $atts = array() ): string {
		return Renderer::render( CurrentItem::find( is_array( $atts ) ? absint( $atts['id'] ?? 0 ) : 0 ) );
	} // shortcode()

	/**
	 * Add the FAQs after the content, unless the content already shows them.
	 *
	 * @param mixed $content Finished content.
	 * @return mixed
	 */
	public static function automatic( mixed $content ): mixed {
		if ( ! is_string( $content ) || ! CurrentItem::isMainContent() ) {
			return $content;
		} // if
		$post = get_post();
		if ( ! $post instanceof WP_Post || 'auto' !== Settings::forItem( 'faq_placement', $post ) || str_contains( $content, Renderer::marker( $post->ID ) ) ) {
			return $content;
		} // if
		return $content . Renderer::render( $post );
	} // automatic()
} // class Module
