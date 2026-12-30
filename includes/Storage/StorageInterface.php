<?php
/**
 * Field value storage contract.
 *
 * @package SpiderBoxes\Storage
 */

declare(strict_types=1);

namespace SpiderBoxes\Storage;

interface StorageInterface {

	public function get( int $object_id, string $object_type, string $key, string $context = 'default' ): mixed;

	public function set( int $object_id, string $object_type, string $key, mixed $value, string $context = 'default' ): bool;

	public function delete( int $object_id, string $object_type, string $key, string $context = 'default' ): bool;
}
