<?php
/**
 * Resolves the active storage driver.
 *
 * @package SpiderBoxes\Storage
 */

declare(strict_types=1);

namespace SpiderBoxes\Storage;

class StorageManager {

	public function driver(): StorageInterface {
		$options = get_option( 'spider_boxes_options', array() );
		$driver  = is_array( $options ) ? (string) ( $options['custom_field_storage'] ?? 'wp_meta' ) : 'wp_meta';

		return 'custom_table' === $driver ? new CustomTableStorage() : new WpMetaStorage();
	}

	public function get( int $object_id, string $object_type, string $key, string $context = 'default' ): mixed {
		return $this->driver()->get( $object_id, $object_type, $key, $context );
	}

	public function set( int $object_id, string $object_type, string $key, mixed $value, string $context = 'default' ): bool {
		return $this->driver()->set( $object_id, $object_type, $key, $value, $context );
	}
}
