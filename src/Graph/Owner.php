<?php
/**
 * Who supplies the page's structured data.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Graph;

defined( 'ABSPATH' ) || exit;

/**
 * Detects SEO plugins. Anything we have not tested counts as an owner.
 */
final class Owner {

	public const OURS   = 'ours';
	public const ADAPT  = 'adapt';
	public const THEIRS = 'theirs';

	/**
	 * The plugin that owns the page data, and what we do about it.
	 *
	 * @return array{mode:string,name:string}
	 */
	public static function find(): array {
		$found = array_filter( array( self::yoast(), self::rankMath(), self::aioseo(), self::seopress(), self::others() ) );
		$modes = array_column( $found, 'mode' );
		$mode  = self::OURS;
		if ( in_array( self::THEIRS, $modes, true ) ) {
			$mode = self::THEIRS;
		} elseif ( in_array( self::ADAPT, $modes, true ) ) {
			$mode = self::ADAPT;
		} // if

		/**
		 * Filters who owns the page data, for themes or plugins we cannot detect.
		 *
		 * @param string $mode One of: ours, adapt, theirs.
		 */
		$filtered = apply_filters( 'phx_aeo_essentials_graph_owner', $mode );
		return array(
			'mode' => in_array( $filtered, array( self::OURS, self::ADAPT, self::THEIRS ), true ) ? $filtered : self::THEIRS,
			'name' => implode( ', ', array_column( $found, 'name' ) ),
		);
	} // find()

	/**
	 * Yoast SEO.
	 *
	 * @return array{mode:string,name:string}|null
	 */
	private static function yoast(): ?array {
		if ( ! defined( 'WPSEO_VERSION' ) ) {
			return null;
		} // if
		return self::found( 'Yoast SEO', defined( 'WPSEO_PREMIUM_VERSION' ) ? self::THEIRS : self::ADAPT );
	} // yoast()

	/**
	 * Rank Math. Its schema module can be off, and then nothing owns the page.
	 *
	 * @return array{mode:string,name:string}|null
	 */
	private static function rankMath(): ?array {
		if ( ! defined( 'RANK_MATH_VERSION' ) ) {
			return null;
		} // if
		if ( defined( 'RANK_MATH_PRO_VERSION' ) || defined( 'RANK_MATH_PRO_FILE' ) ) {
			return self::found( 'Rank Math', self::THEIRS );
		} // if
		$modules = get_option( 'rank_math_modules' );
		return is_array( $modules ) && ! in_array( 'rich-snippet', $modules, true ) ? null : self::found( 'Rank Math', self::ADAPT );
	} // rankMath()

	/**
	 * All in One SEO.
	 *
	 * @return array{mode:string,name:string}|null
	 */
	private static function aioseo(): ?array {
		if ( ! defined( 'AIOSEO_VERSION' ) || ! function_exists( 'aioseo' ) ) {
			return null;
		} // if
		$plugin = aioseo();
		return self::found( 'All in One SEO', is_object( $plugin ) && false === ( $plugin->pro ?? null ) ? self::ADAPT : self::THEIRS );
	} // aioseo()

	/**
	 * SEOPress. The free build describes only the home page, so other pages are ours.
	 *
	 * @return array{mode:string,name:string}|null
	 */
	private static function seopress(): ?array {
		if ( ! defined( 'SEOPRESS_VERSION' ) ) {
			return null;
		} // if
		return self::found( 'SEOPress', defined( 'SEOPRESS_PRO_VERSION' ) || is_front_page() ? self::THEIRS : self::OURS );
	} // seopress()

	/**
	 * Plugins we stand down beside.
	 *
	 * SiteSEO's free build and SEO SIMPLE PACK are absent because they describe no pages.
	 *
	 * @return array{mode:string,name:string}|null
	 */
	private static function others(): ?array {
		$known = array(
			'SURERANK_VERSION'          => 'SureRank',
			'THE_SEO_FRAMEWORK_VERSION' => 'The SEO Framework',
			'SASWP_VERSION'             => 'Schema & Structured Data',
			'SLIM_SEO_VER'              => 'Slim SEO',
			'SITESEO_PRO_VERSION'       => 'SiteSEO Pro',
		);
		$names = array_filter( $known, 'defined', ARRAY_FILTER_USE_KEY );
		return array() === $names ? null : self::found( implode( ', ', $names ), self::THEIRS );
	} // others()

	/**
	 * Build a result.
	 *
	 * @param string $name Plugin name.
	 * @param string $mode What we do.
	 * @return array{mode:string,name:string}
	 */
	private static function found( string $name, string $mode ): array {
		return array(
			'mode' => $mode,
			'name' => $name,
		);
	} // found()
} // class Owner
