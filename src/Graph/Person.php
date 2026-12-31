<?php
/**
 * Person nodes.
 *
 * @package phx\AeoEssentials
 */

namespace phx\AeoEssentials\Graph;

use phx\AeoEssentials\Core\Text;

defined( 'ABSPATH' ) || exit;

/**
 * Turns a public author record into structured data.
 */
final class Person {

	/**
	 * A stable ID that reveals no account name or email.
	 *
	 * @param array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]} $author Public record.
	 * @return string
	 */
	public static function id( array $author ): string {
		return home_url( '/' ) . '#phx-person-' . substr( md5( '' !== $author['source'] ? $author['source'] : $author['name'] ), 0, 12 );
	} // id()

	/**
	 * The node, without missing facts.
	 *
	 * @param array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]} $author Public record.
	 * @return array<string,mixed>
	 */
	public static function node( array $author ): array {
		return array(
			'@type' => 'Person',
			'@id'   => self::id( $author ),
			'name'  => $author['name'],
		) + self::facts( $author );
	} // node()

	/**
	 * Everything except the name.
	 *
	 * @param array{source:string,name:string,bio:string,job:string,url:string,image:int,links:string[]} $author Public record.
	 * @return array<string,mixed>
	 */
	public static function facts( array $author ): array {
		return array_filter(
			array(
				'url'         => $author['url'],
				'description' => Text::plain( $author['bio'] ),
				'jobTitle'    => $author['job'],
				'image'       => self::image( $author['image'] ),
				'sameAs'      => $author['links'],
			),
			static fn( $value ): bool => '' !== $value && array() !== $value
		);
	} // facts()

	/**
	 * Image node for an attachment, or an empty array.
	 *
	 * @param int $attachment_id Attachment ID.
	 * @return array<string,mixed>
	 */
	public static function image( int $attachment_id ): array {
		$image = $attachment_id > 0 ? wp_get_attachment_image_src( $attachment_id, 'full' ) : false;
		if ( ! is_array( $image ) || '' === (string) $image[0] ) {
			return array();
		} // if
		$node = array(
			'@type' => 'ImageObject',
			'url'   => $image[0],
		);
		return $image[1] > 0 && $image[2] > 0 ? $node + array(
			'width'  => $image[1],
			'height' => $image[2],
		) : $node;
	} // image()
} // class Person
