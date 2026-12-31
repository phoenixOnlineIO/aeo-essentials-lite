<?php
/**
 * Public author profile.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Authors;

use phx\AeoEssentials\Core\Text;
use WP_User;

defined( 'ABSPATH' ) || exit;

/**
 * Fields people add to their WordPress profile. Everything here is meant to be public.
 */
final class Profile {

	public const KEY = '_phx_aeo_essentials_author';

	/**
	 * Stored fields.
	 *
	 * @param int $user_id User ID.
	 * @return array{bio:string,job:string,dest:string,page:int,url:string,image:int,links:string[]}
	 */
	public static function get( int $user_id ): array {
		return self::clean( get_user_meta( $user_id, self::KEY, true ) );
	} // get()

	/**
	 * Clean submitted or stored fields.
	 *
	 * @param mixed $value Fields.
	 * @return array{bio:string,job:string,dest:string,page:int,url:string,image:int,links:string[]}
	 */
	public static function clean( mixed $value ): array {
		$value = is_array( $value ) ? $value : array();
		$links = $value['links'] ?? array();
		$links = is_string( $links ) ? preg_split( '/\R/', $links ) : $links;
		$dest  = $value['dest'] ?? '';
		return array(
			'bio'   => Text::bio( $value['bio'] ?? '' ),
			'job'   => Text::line( $value['job'] ?? '' ),
			'dest'  => in_array( $dest, array( 'archive', 'page', 'url', 'none' ), true ) ? $dest : 'archive',
			'page'  => absint( $value['page'] ?? 0 ),
			'url'   => self::webAddress( $value['url'] ?? '' ),
			'image' => absint( $value['image'] ?? 0 ),
			'links' => array_slice( array_values( array_unique( array_filter( array_map( array( self::class, 'webAddress' ), is_array( $links ) ? $links : array() ) ) ) ), 0, 10 ),
		);
	} // clean()

	/**
	 * A full http or https address, or an empty string.
	 *
	 * @param mixed $value Submitted value.
	 * @return string
	 */
	private static function webAddress( mixed $value ): string {
		$url = is_string( $value ) ? trim( $value ) : '';
		return 1 === preg_match( '~^https?://[^\s/]+~i', $url ) ? sanitize_url( $url, array( 'http', 'https' ) ) : '';
	} // webAddress()

	/**
	 * Hook registration for the profile screen.
	 *
	 * @return void
	 */
	public static function start(): void {
		foreach ( array( 'show_user_profile', 'edit_user_profile' ) as $hook ) {
			add_action( $hook, array( self::class, 'fields' ) );
		} // foreach
		foreach ( array( 'personal_options_update', 'edit_user_profile_update' ) as $hook ) {
			add_action( $hook, array( self::class, 'save' ) );
		} // foreach
	} // start()

	/**
	 * Print the profile fields.
	 *
	 * @param mixed $user User being edited.
	 * @return void
	 */
	public static function fields( mixed $user = null ): void {
		if ( ! $user instanceof WP_User ) {
			return;
		} // if
		$data   = self::get( $user->ID );
		$name   = static fn( string $field ): string => 'phx_aeo_essentials_author[' . $field . ']';
		$images = current_user_can( 'upload_files' );
		if ( $images ) {
			wp_enqueue_media();
			wp_enqueue_script( 'phx-aeo-essentials-profile' );
		} // if
		wp_nonce_field( 'phx_aeo_essentials_author_' . $user->ID, 'phx_aeo_essentials_author_nonce' );
		$choices = array(
			'archive' => __( 'Their list of posts', 'aeo-essentials' ),
			'page'    => __( 'A page on this site', 'aeo-essentials' ),
			'url'     => __( 'Another web address', 'aeo-essentials' ),
			'none'    => __( 'No link', 'aeo-essentials' ),
		);
		?>
		<h2><?php esc_html_e( 'Public author profile', 'aeo-essentials' ); ?></h2>
		<p><?php esc_html_e( 'AEO Essentials shows these details to readers. Leave anything blank that should stay private.', 'aeo-essentials' ); ?></p>
		<table class="form-table" role="presentation">
			<tr><th scope="row"><label for="phx-aeo-bio"><?php esc_html_e( 'Short biography', 'aeo-essentials' ); ?></label></th>
				<td><textarea id="phx-aeo-bio" name="<?php echo esc_attr( $name( 'bio' ) ); ?>" rows="3" class="large-text" aria-describedby="phx-aeo-bio-help"><?php echo esc_textarea( $data['bio'] ); ?></textarea>
				<p class="description" id="phx-aeo-bio-help"><?php esc_html_e( 'If this is blank, the Biographical Info above is used. Links, bold and italic are allowed.', 'aeo-essentials' ); ?></p></td></tr>
			<tr><th scope="row"><label for="phx-aeo-job"><?php esc_html_e( 'Job title', 'aeo-essentials' ); ?></label></th>
				<td><input type="text" id="phx-aeo-job" class="regular-text" name="<?php echo esc_attr( $name( 'job' ) ); ?>" value="<?php echo esc_attr( $data['job'] ); ?>"></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Name links to', 'aeo-essentials' ); ?></th>
				<td><fieldset><legend class="screen-reader-text"><?php esc_html_e( 'Name links to', 'aeo-essentials' ); ?></legend>
				<?php foreach ( $choices as $value => $label ) : ?>
					<label><input type="radio" name="<?php echo esc_attr( $name( 'dest' ) ); ?>" value="<?php echo esc_attr( $value ); ?>" <?php checked( $data['dest'], $value ); ?>> <?php echo esc_html( $label ); ?></label><br>
				<?php endforeach; ?>
				</fieldset></td></tr>
			<tr><th scope="row"><label for="phx-aeo-page"><?php esc_html_e( 'Page', 'aeo-essentials' ); ?></label></th>
				<td>
				<?php
				wp_dropdown_pages(
					array(
						'id'                => 'phx-aeo-page',
						'name'              => esc_attr( $name( 'page' ) ),
						'selected'          => absint( $data['page'] ),
						'show_option_none'  => esc_html__( 'Choose a page', 'aeo-essentials' ),
						'option_none_value' => '0',
					)
				);
				?>
				</td></tr>
			<tr><th scope="row"><label for="phx-aeo-url"><?php esc_html_e( 'Web address', 'aeo-essentials' ); ?></label></th>
				<td><input type="url" id="phx-aeo-url" class="regular-text" name="<?php echo esc_attr( $name( 'url' ) ); ?>" value="<?php echo esc_attr( $data['url'] ); ?>"></td></tr>
			<tr><th scope="row"><?php esc_html_e( 'Photo', 'aeo-essentials' ); ?></th>
				<td><input type="hidden" id="phx-aeo-image" name="<?php echo esc_attr( $name( 'image' ) ); ?>" value="<?php echo esc_attr( (string) $data['image'] ); ?>">
				<div id="phx-aeo-image-preview"><?php echo wp_get_attachment_image( $data['image'], array( 96, 96 ) ); ?></div>
				<?php if ( $images ) : ?>
					<button type="button" class="button" id="phx-aeo-image-choose"><?php esc_html_e( 'Choose photo', 'aeo-essentials' ); ?></button>
					<button type="button" class="button" id="phx-aeo-image-remove"><?php esc_html_e( 'Remove photo', 'aeo-essentials' ); ?></button>
				<?php endif; ?>
				</td></tr>
			<tr><th scope="row"><label for="phx-aeo-links"><?php esc_html_e( 'Profile links', 'aeo-essentials' ); ?></label></th>
				<td><textarea id="phx-aeo-links" name="<?php echo esc_attr( $name( 'links' ) ); ?>" rows="3" class="large-text code" aria-describedby="phx-aeo-links-help"><?php echo esc_textarea( implode( "\n", $data['links'] ) ); ?></textarea>
				<p class="description" id="phx-aeo-links-help"><?php esc_html_e( 'Their other public profiles, one full web address per line. Up to 10.', 'aeo-essentials' ); ?></p></td></tr>
		</table>
		<?php
	} // fields()

	/**
	 * Save the profile fields.
	 *
	 * @param mixed $user_id User being saved.
	 * @return void
	 */
	public static function save( mixed $user_id = 0 ): void {
		$user_id = is_scalar( $user_id ) ? absint( $user_id ) : 0;
		$nonce   = isset( $_POST['phx_aeo_essentials_author_nonce'] ) ? sanitize_key( $_POST['phx_aeo_essentials_author_nonce'] ) : '';
		if ( 1 > (int) wp_verify_nonce( $nonce, 'phx_aeo_essentials_author_' . $user_id ) || ! current_user_can( 'edit_user', $user_id ) ) {
			return;
		} // if
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- cleaned field by field in clean().
		$posted = isset( $_POST['phx_aeo_essentials_author'] ) ? wp_unslash( $_POST['phx_aeo_essentials_author'] ) : null;
		if ( ! is_array( $posted ) ) {
			return;
		} // if
		$stored = get_user_meta( $user_id, self::KEY, true );
		update_user_meta( $user_id, self::KEY, wp_slash( self::clean( $posted ) + ( is_array( $stored ) ? $stored : array() ) ) );
	} // save()
} // class Profile
