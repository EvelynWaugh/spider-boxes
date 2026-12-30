<?php
/**
 * Custom table meta storage.
 *
 * @package SpiderBoxes\Storage
 */

declare(strict_types=1);

namespace SpiderBoxes\Storage;

use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Repositories\MetaRepository;

class CustomTableStorage implements StorageInterface {

	private MetaRepository $repository;

	public function __construct() {
		$repo = DatabaseManager::get_repository( 'meta' );
		assert( $repo instanceof MetaRepository );
		$this->repository = $repo;
	}

	public function get( int $object_id, string $object_type, string $key, string $context = 'default' ): mixed {
		return $this->repository->get_value( $object_id, $object_type, $key, $context );
	}

	public function set( int $object_id, string $object_type, string $key, mixed $value, string $context = 'default' ): bool {
		return $this->repository->save_value( $object_id, $object_type, $key, $value, $context );
	}

	public function delete( int $object_id, string $object_type, string $key, string $context = 'default' ): bool {
		return $this->repository->delete_value( $object_id, $object_type, $key, $context );
	}
}
