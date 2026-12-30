<?php
/**
 * WordPress native meta storage.
 *
 * @package SpiderBoxes\Storage
 */

declare(strict_types=1);

namespace SpiderBoxes\Storage;

class WpMetaStorage implements StorageInterface {

	public function get( int $object_id, string $object_type, string $key, string $context = 'default' ): mixed {
		return match ( $object_type ) {
			'term'    => get_term_meta( $object_id, $key, true ),
			'user'    => get_user_meta( $object_id, $key, true ),
			'comment' => get_comment_meta( $object_id, $key, true ),
			'settings'=> get_option( 'spider_boxes_' . $key, '' ),
			default   => get_post_meta( $object_id, $key, true ),
		};
	}

	public function set( int $object_id, string $object_type, string $key, mixed $value, string $context = 'default' ): bool {
		$result = match ( $object_type ) {
			'term'     => update_term_meta( $object_id, $key, $value ),
			'user'     => update_user_meta( $object_id, $key, $value ),
			'comment'  => update_comment_meta( $object_id, $key, $value ),
			'settings' => update_option( 'spider_boxes_' . $key, $value ),
			default    => update_post_meta( $object_id, $key, $value ),
		};

		return false !== $result;
	}

	public function delete( int $object_id, string $object_type, string $key, string $context = 'default' ): bool {
		return match ( $object_type ) {
			'term'     => (bool) delete_term_meta( $object_id, $key ),
			'user'     => (bool) delete_user_meta( $object_id, $key ),
			'comment'  => (bool) delete_comment_meta( $object_id, $key ),
			'settings' => delete_option( 'spider_boxes_' . $key ),
			default    => (bool) delete_post_meta( $object_id, $key ),
		};
	}
}
