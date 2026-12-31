<?php
/**
 * Editor screens.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Admin;

use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Core\Types;
use phx\AeoEssentials\Faqs\Store;
use WP_Post;
use const phx\AeoEssentials\VERSION;

defined( 'ABSPATH' ) || exit;

/**
 * One interface for both editors: a panel where the type supports it, otherwise a box.
 */
final class Editor {

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function start(): void {
		add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue' ) );
		add_action( 'add_meta_boxes', array( self::class, 'box' ), 10, 2 );
		add_action( 'save_post', array( self::class, 'save' ), 10, 2 );
	} // start()

	/**
	 * Load the interface.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		$file     = dirname( __DIR__, 2 ) . '/aeo-essentials.php';
		$screen   = is_admin() ? get_current_screen() : null;
		$type     = null !== $screen && 'post' === $screen->base ? $screen->post_type : '';
		$is_block = null !== $screen && $screen->is_block_editor();
		$needs    = array( 'wp-a11y', 'wp-api-fetch', 'wp-autop', 'wp-components', 'wp-element', 'wp-i18n' );
		if ( $is_block ) {
			array_push( $needs, 'wp-block-editor', 'wp-blocks', 'wp-core-data', 'wp-data', 'wp-server-side-render' );
			if ( '' !== $type ) {
				array_push( $needs, 'wp-editor', 'wp-plugins' );
			} // if
		} // if
		wp_enqueue_script( 'phx-aeo-essentials-editor', plugins_url( 'assets/editor.js', $file ), $needs, VERSION, true );
		wp_set_script_translations( 'phx-aeo-essentials-editor', 'aeo-essentials' );
		wp_enqueue_style( 'phx-aeo-essentials-editor', plugins_url( 'assets/editor.css', $file ), array( 'wp-components' ), VERSION );

		$object   = get_post_type_object( $type );
		$defaults = array();
		foreach ( '' === $type ? array() : array_keys( Settings::CHOICES ) as $key ) {
			$defaults[ $key ] = Settings::forType( $key, $type );
		} // foreach
		$data = array(
			'faqKey'     => Store::KEY,
			'itemKey'    => Settings::ITEM_KEY,
			'authors'    => Settings::isOn( 'authors' ),
			'faqs'       => Settings::isOn( 'faqs' ),
			'graph'      => Settings::isOn( 'graph' ),
			'isPage'     => 'page' === $type,
			'panel'      => $is_block && '' !== $type && self::usesPanel( $type ),
			'defaults'   => $defaults,
			'pickAuthor' => null !== $object && current_user_can( $object->cap->edit_others_posts ),
		);
		wp_add_inline_script( 'phx-aeo-essentials-editor', 'window.phxAeoEssentials = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP ) . ';', 'before' );
	} // enqueue()

	/**
	 * Whether the block editor can save this type's fields itself.
	 *
	 * @param string $type Post type name.
	 * @return bool
	 */
	private static function usesPanel( string $type ): bool {
		return Types::isEligible( $type ) && post_type_supports( $type, 'custom-fields' );
	} // usesPanel()

	/**
	 * Add the box where there is no panel.
	 *
	 * @param mixed $type Post type name.
	 * @param mixed $post Item.
	 * @return void
	 */
	public static function box( mixed $type = '', mixed $post = null ): void {
		$screen = get_current_screen();
		if ( ! is_string( $type ) || ! $post instanceof WP_Post || ! Types::isEligible( $type ) || ( null !== $screen && $screen->is_block_editor() && self::usesPanel( $type ) ) ) {
			return;
		} // if
		add_meta_box( 'phx-aeo-essentials', __( 'AEO Essentials', 'aeo-essentials' ), array( self::class, 'fields' ), $type, 'normal', 'high' );
		if ( null !== $screen && ! $screen->is_block_editor() ) {
			self::enqueue();
		} // if
	} // box()

	/**
	 * Print the box. Without scripts, the hidden fields save back unchanged.
	 *
	 * @param WP_Post $post Item.
	 * @return void
	 */
	public static function fields( WP_Post $post ): void {
		wp_nonce_field( 'phx_aeo_essentials_item_' . $post->ID, 'phx_aeo_essentials_item_nonce', false );
		foreach ( array( Store::KEY, Settings::ITEM_KEY ) as $key ) {
			$value = get_post_meta( $post->ID, $key, true );
			printf( '<input type="hidden" id="%1$s" name="%1$s" value="%2$s">', esc_attr( $key ), esc_attr( (string) wp_json_encode( is_array( $value ) ? $value : array() ) ) );
		} // foreach
		echo '<div id="phx-aeo-essentials-box"><p>' . esc_html__( 'This box needs JavaScript. Your saved details are not affected.', 'aeo-essentials' ) . '</p></div>';
	} // fields()

	/**
	 * Save the box.
	 *
	 * @param mixed $post_id Item ID.
	 * @param mixed $post    Item. Other plugins may leave it out.
	 * @return void
	 */
	public static function save( mixed $post_id = 0, mixed $post = null ): void {
		$post_id = is_scalar( $post_id ) ? absint( $post_id ) : 0;
		$post    = $post_id > 0 && ! $post instanceof WP_Post ? get_post( $post_id ) : $post;
		if ( ! $post instanceof WP_Post || $post_id !== $post->ID ) {
			return;
		} // if
		$nonce = isset( $_POST['phx_aeo_essentials_item_nonce'] ) ? sanitize_key( $_POST['phx_aeo_essentials_item_nonce'] ) : '';
		if ( 1 > (int) wp_verify_nonce( $nonce, 'phx_aeo_essentials_item_' . $post_id ) || ! Types::isEligible( $post->post_type ) || ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		} // if
		$cleaners = array(
			Store::KEY         => array( Store::class, 'clean' ),
			Settings::ITEM_KEY => array( Settings::class, 'cleanItem' ),
		);
		foreach ( $cleaners as $key => $clean ) {
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- JSON, cleaned field by field below.
			$json  = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : null;
			$value = is_string( $json ) ? json_decode( $json, true ) : null;
			if ( ! is_array( $value ) ) {
				continue;
			} // if
			$value = $clean( $value );
			if ( array() === $value && ! metadata_exists( 'post', $post_id, $key ) ) {
				continue;
			} // if
			update_post_meta( $post_id, $key, wp_slash( $value ) );
		} // foreach
	} // save()
} // class Editor
