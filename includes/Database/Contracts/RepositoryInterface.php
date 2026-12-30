<?php
/**
 * Repository contract.
 *
 * @package SpiderBoxes\Database\Contracts
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Contracts;

use Illuminate\Support\Collection;

interface RepositoryInterface {

	/**
	 * @return array<string, mixed>|null
	 */
	public function find( int|string $id ): ?array;

	/**
	 * @param array<string, mixed> $filters Optional filters.
	 */
	public function all( array $filters = array() ): Collection;

	/**
	 * @param array<string, mixed> $data Record data.
	 * @return int|false Insert id or false.
	 */
	public function create( array $data ): int|false;

	/**
	 * @param array<string, mixed> $data Updated data.
	 */
	public function update( int|string $id, array $data ): bool;

	public function delete( int|string $id ): bool;

	public function exists( int|string $id ): bool;
}
