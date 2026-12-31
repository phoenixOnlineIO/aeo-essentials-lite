<?php
/**
 * Template functions for themes.
 *
 * @package phx\AeoEssentials
 */

use phx\AeoEssentials\Authors\Box;
use phx\AeoEssentials\Core\CurrentItem;
use phx\AeoEssentials\Faqs\Renderer;

defined( 'ABSPATH' ) || exit;

/**
 * Author box for an item, as escaped HTML ready to print.
 *
 * @param int $item_id Item ID, or 0 for the current item.
 * @return string
 */
function phx_aeo_essentials_render_author( int $item_id = 0 ): string {
	return Box::render( CurrentItem::find( $item_id ) );
} // phx_aeo_essentials_render_author()

/**
 * FAQs for an item, as escaped HTML ready to print.
 *
 * @param int $item_id Item ID, or 0 for the current item.
 * @return string
 */
function phx_aeo_essentials_render_faqs( int $item_id = 0 ): string {
	return Renderer::render( CurrentItem::find( $item_id ) );
} // phx_aeo_essentials_render_faqs()
