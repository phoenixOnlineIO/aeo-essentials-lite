<?php
/**
 * Settings screen.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Admin;

use phx\AeoEssentials\Core\Settings;
use phx\AeoEssentials\Core\Text;
use phx\AeoEssentials\Core\Types;
use phx\AeoEssentials\Graph\Owner;

defined( 'ABSPATH' ) || exit;

/**
 * Settings, AEO Essentials. Saves only the fields it shows and keeps the rest.
 */
final class SettingsPage {

	private const ACTION = 'phx_aeo_essentials_save';

	/**
	 * Hook registration.
	 *
	 * @return void
	 */
	public static function start(): void {
		add_action(
			'admin_menu',
			static function (): void {
				add_options_page( __( 'AEO Essentials', 'aeo-essentials' ), __( 'AEO Essentials', 'aeo-essentials' ), 'manage_options', 'aeo-essentials', array( self::class, 'page' ) );
			}
		);
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'save' ) );
	} // start()

	/**
	 * Labels for each inheritable setting.
	 *
	 * @return array<string,array{label:string,choices:array<string,string>}>
	 */
	private static function labels(): array {
		return array(
			'author_box'    => array(
				'label'   => __( 'Author box', 'aeo-essentials' ),
				'choices' => array(
					'show' => __( 'Show after the content', 'aeo-essentials' ),
					'hide' => __( 'Do not add automatically', 'aeo-essentials' ),
				),
			),
			'faq_placement' => array(
				'label'   => __( 'FAQs', 'aeo-essentials' ),
				'choices' => array(
					'auto'   => __( 'Show after the content', 'aeo-essentials' ),
					'manual' => __( 'Only where I place them', 'aeo-essentials' ),
				),
			),
			'entity'        => array(
				'label'   => __( 'What each item is', 'aeo-essentials' ),
				'choices' => array(
					'none'         => __( 'Just a page', 'aeo-essentials' ),
					'BlogPosting'  => __( 'Blog post', 'aeo-essentials' ),
					'Article'      => __( 'Article', 'aeo-essentials' ),
					'NewsArticle'  => __( 'News article', 'aeo-essentials' ),
					'TechArticle'  => __( 'Technical article', 'aeo-essentials' ),
					'Report'       => __( 'Report', 'aeo-essentials' ),
					'CreativeWork' => __( 'Other written or creative work', 'aeo-essentials' ),
					'other'        => __( 'Something else, such as a product or event', 'aeo-essentials' ),
				),
			),
			'author_data'   => array(
				'label'   => __( 'Author in page data', 'aeo-essentials' ),
				'choices' => array(
					'include' => __( 'Include if readers can see it', 'aeo-essentials' ),
					'omit'    => __( 'Leave out', 'aeo-essentials' ),
				),
			),
		);
	} // labels()

	/**
	 * Say who supplies the page data on this site.
	 *
	 * @return string
	 */
	private static function ownerText(): string {
		$owner = Owner::find();
		if ( Owner::ADAPT === $owner['mode'] ) {
			/* translators: %s: plugin name. */
			return sprintf( __( '%s supplies the page data on this site. AEO Essentials only fills in author details it leaves out.', 'aeo-essentials' ), $owner['name'] );
		} // if
		if ( Owner::THEIRS === $owner['mode'] ) {
			/* translators: %s: plugin name. */
			return sprintf( __( 'Page data is left to %s. AEO Essentials adds only FAQ data, to avoid duplicates.', 'aeo-essentials' ), '' !== $owner['name'] ? $owner['name'] : __( 'another plugin or the theme', 'aeo-essentials' ) );
		} // if
		if ( '' !== $owner['name'] ) {
			/* translators: %s: plugin name. */
			return sprintf( __( '%s describes only the home page, so AEO Essentials supplies the page data everywhere else.', 'aeo-essentials' ), $owner['name'] );
		} // if
		return __( 'No other plugin was found supplying page data, so AEO Essentials supplies it.', 'aeo-essentials' );
	} // ownerText()

	/**
	 * Print the screen.
	 *
	 * @return void
	 */
	public static function page(): void {
		$all    = Settings::all();
		$types  = is_array( $all['types'] ?? null ) ? $all['types'] : array();
		$labels = self::labels();
		$switch = static function ( string $name, bool $on, string $label ): void {
			printf( '<p><label><input type="checkbox" name="%s" value="1" %s> %s</label></p>', esc_attr( $name ), checked( $on, true, false ), esc_html( $label ) );
		};
		?>
		<div class="wrap">
			<h1><?php esc_html_e( 'AEO Essentials', 'aeo-essentials' ); ?></h1>
			<?php if ( isset( $_GET['saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only. ?>
				<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'aeo-essentials' ); ?></p></div>
			<?php endif; ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="<?php echo esc_attr( self::ACTION ); ?>">
				<?php wp_nonce_field( self::ACTION ); ?>
				<h2><?php esc_html_e( 'Features', 'aeo-essentials' ); ?></h2>
				<p><?php esc_html_e( 'Nothing appears on your site until you turn it on here.', 'aeo-essentials' ); ?></p>
				<?php
				$switch( 'modules[authors]', Settings::isOn( 'authors' ), __( 'Author profiles and author box', 'aeo-essentials' ) );
				$switch( 'modules[faqs]', Settings::isOn( 'faqs' ), __( 'FAQs, with matching structured data', 'aeo-essentials' ) );
				$switch( 'modules[graph]', Settings::isOn( 'graph' ), __( 'Page data: tell search engines and AI services what each page is and who wrote it', 'aeo-essentials' ) );
				?>
				<p class="description"><?php echo esc_html( self::ownerText() ); ?></p>
				<p class="description"><?php esc_html_e( 'Google no longer shows FAQ rich results. FAQs still help readers, and other services may read the data.', 'aeo-essentials' ); ?></p>
				<h2><?php esc_html_e( 'Where they appear', 'aeo-essentials' ); ?></h2>
				<p><?php esc_html_e( 'You can change this for a single item in its editor.', 'aeo-essentials' ); ?></p>
				<table class="widefat striped" style="max-width:90em">
					<thead><tr><th scope="col"><?php esc_html_e( 'Content type', 'aeo-essentials' ); ?></th>
					<?php foreach ( $labels as $label ) : ?>
						<th scope="col"><?php echo esc_html( $label['label'] ); ?></th>
					<?php endforeach; ?>
					<th scope="col"><?php esc_html_e( 'Theme shows the author', 'aeo-essentials' ); ?></th>
					</tr></thead><tbody>
					<?php
					foreach ( Types::eligible() as $type ) :
						$type_label = get_post_type_object( $type )->labels->name ?? $type;
						?>
						<tr><th scope="row"><?php echo esc_html( $type_label ); ?></th>
						<?php foreach ( $labels as $key => $label ) : ?>
							<td><select name="<?php echo esc_attr( "types[$type][$key]" ); ?>" aria-label="<?php echo esc_attr( $type_label . ': ' . $label['label'] ); ?>">
							<?php foreach ( $label['choices'] as $value => $text ) : ?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( Settings::forType( $key, $type )['value'], $value ); ?>><?php echo esc_html( $text ); ?></option>
							<?php endforeach; ?>
							</select></td>
						<?php endforeach; ?>
						<td><input type="checkbox" name="<?php echo esc_attr( "types[$type][byline]" ); ?>" value="1" aria-label="<?php echo esc_attr( $type_label . ': ' . __( 'Theme shows the author', 'aeo-essentials' ) ); ?>" <?php checked( Settings::hasByline( $type ) ); ?>></td>
						</tr>
					<?php endforeach; ?>
				</tbody></table>
				<p class="description"><?php esc_html_e( 'Tick “Theme shows the author” only if you can see the author’s name on those pages. Author details go into the page data only when readers can see an author too.', 'aeo-essentials' ); ?></p>
				<h2><?php esc_html_e( 'FAQ heading', 'aeo-essentials' ); ?></h2>
				<p><label for="phx-aeo-heading"><?php esc_html_e( 'Heading above the questions', 'aeo-essentials' ); ?></label><br>
				<input type="text" id="phx-aeo-heading" name="faq_heading" class="regular-text" value="<?php echo esc_attr( is_string( $all['faq_heading'] ?? null ) ? $all['faq_heading'] : '' ); ?>" placeholder="<?php esc_attr_e( 'Frequently asked questions', 'aeo-essentials' ); ?>"></p>
				<h2><?php esc_html_e( 'Deleting the plugin', 'aeo-essentials' ); ?></h2>
				<?php
				$switch( 'delete_data', true === ( $all['delete_data'] ?? false ), __( 'Also delete all FAQs, author profiles and settings when the plugin is deleted', 'aeo-essentials' ) );
				submit_button();
				?>
			</form>
		</div>
		<?php
	} // page()

	/**
	 * Save the screen.
	 *
	 * @return void
	 */
	public static function save(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'You are not allowed to change these settings.', 'aeo-essentials' ), '', array( 'response' => 403 ) );
		} // if
		check_admin_referer( self::ACTION );
		$all     = Settings::all();
		$modules = is_array( $all['modules'] ?? null ) ? $all['modules'] : array();
		$types   = is_array( $all['types'] ?? null ) ? $all['types'] : array();
		$modules = array(
			'authors' => isset( $_POST['modules']['authors'] ),
			'faqs'    => isset( $_POST['modules']['faqs'] ),
			'graph'   => isset( $_POST['modules']['graph'] ),
		) + $modules;
		foreach ( Types::eligible() as $type ) {
			foreach ( array_keys( Settings::CHOICES ) as $key ) {
				$value = Settings::valid( $key, isset( $_POST['types'][ $type ][ $key ] ) ? sanitize_text_field( wp_unslash( $_POST['types'][ $type ][ $key ] ) ) : null );
				if ( null !== $value ) {
					$types[ $type ]         = is_array( $types[ $type ] ?? null ) ? $types[ $type ] : array();
					$types[ $type ][ $key ] = $value;
				} // if
			} // foreach
			$types[ $type ]           = is_array( $types[ $type ] ?? null ) ? $types[ $type ] : array();
			$types[ $type ]['byline'] = isset( $_POST['types'][ $type ]['byline'] );
		} // foreach
		$all['modules']     = $modules;
		$all['types']       = $types;
		$all['faq_heading'] = Text::line( isset( $_POST['faq_heading'] ) ? sanitize_text_field( wp_unslash( $_POST['faq_heading'] ) ) : '' );
		$all['delete_data'] = isset( $_POST['delete_data'] );
		update_option( Settings::OPTION, $all, true );
		wp_safe_redirect( admin_url( 'options-general.php?page=aeo-essentials&saved=1' ) );
		exit;
	} // save()
} // class SettingsPage
