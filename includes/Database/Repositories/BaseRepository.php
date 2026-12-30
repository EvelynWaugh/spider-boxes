<?php
/**
 * Base repository using stellarwp/db.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

use Illuminate\Support\Collection;
use SpiderBoxes\Database\Contracts\RepositoryInterface;
use StellarWP\DB\DB;

abstract class BaseRepository implements RepositoryInterface {

	protected string $table = '';

	protected string $primary_key = 'id';

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array();

	/**
	 * @var array<int, string>
	 */
	protected array $fillable = array();

	public function __construct() {
		if ( '' === $this->table ) {
			throw new \RuntimeException( 'Table name must be defined in repository.' );
		}
	}

	public function find( int|string $id ): ?array {
		$result = DB::table( $this->table )
			->where( $this->primary_key, $id )
			->get( ARRAY_A );

		return $result ? $this->unserialize_data( $result ) : null;
	}

	public function find_by( string $field, mixed $value ): ?array {
		$result = DB::table( $this->table )
			->where( $field, $value )
			->get( ARRAY_A );

		return $result ? $this->unserialize_data( $result ) : null;
	}

	public function find_by_id_or_slug( int|string $id_or_slug ): ?array {
		if ( is_numeric( $id_or_slug ) ) {
			$found = $this->find( (int) $id_or_slug );
			if ( $found ) {
				return $found;
			}
		}

		if ( in_array( 'slug', $this->fillable, true ) ) {
			return $this->find_by( 'slug', (string) $id_or_slug );
		}

		if ( in_array( 'type', $this->fillable, true ) ) {
			return $this->find_by( 'type', (string) $id_or_slug );
		}

		return null;
	}

	public function all( array $filters = array() ): Collection {
		$query = DB::table( $this->table )->select( '*' );
		$query = $this->apply_filters( $query, $filters );
		$rows  = $query->getAll( ARRAY_A );

		if ( ! $rows ) {
			return collect();
		}

		return collect( $rows )->map( fn( array $row ): array => $this->unserialize_data( $row ) )->values();
	}

	public function create( array $data ): int|false {
		$data   = $this->serialize_data( $this->prepare_data( $data ) );
		$result = DB::table( $this->table )->insert( $data );

		if ( false === $result ) {
			return false;
		}

		return (int) DB::last_insert_id();
	}

	public function update( int|string $id, array $data ): bool {
		if ( ! $this->exists( $id ) ) {
			return false;
		}

		$data   = $this->serialize_data( $this->prepare_data( $data ) );
		$result = DB::table( $this->table )
			->where( $this->primary_key, $id )
			->update( $data );

		return false !== $result;
	}

	public function delete( int|string $id ): bool {
		if ( ! $this->exists( $id ) ) {
			return false;
		}

		$result = DB::table( $this->table )
			->where( $this->primary_key, $id )
			->delete();

		return false !== $result;
	}

	public function exists( int|string $id ): bool {
		$result = DB::table( $this->table )
			->where( $this->primary_key, $id )
			->get();

		return null !== $result;
	}

	public function slug_exists( string $slug, ?int $ignore_id = null ): bool {
		$query = DB::table( $this->table )->where( 'slug', $slug );
		$row   = $query->get( ARRAY_A );

		if ( ! $row ) {
			return false;
		}

		return null === $ignore_id || (int) $row['id'] !== $ignore_id;
	}

	/**
	 * @param array<int, mixed> $values Values.
	 */
	public function where_in( string $field, array $values ): Collection {
		if ( array() === $values ) {
			return collect();
		}

		$rows = DB::table( $this->table )
			->whereIn( $field, $values )
			->getAll( ARRAY_A );

		if ( ! $rows ) {
			return collect();
		}

		return collect( $rows )->map( fn( array $row ): array => $this->unserialize_data( $row ) )->values();
	}

	/**
	 * @param object               $query Query builder.
	 * @param array<string, mixed> $filters Filters.
	 */
	protected function apply_filters( object $query, array $filters ): object {
		$order_by        = $filters['_order_by'] ?? 'id';
		$order_direction = strtoupper( (string) ( $filters['_order_direction'] ?? 'ASC' ) );
		$limit           = $filters['_limit'] ?? null;
		$offset          = $filters['_offset'] ?? null;

		unset( $filters['_order_by'], $filters['_order_direction'], $filters['_limit'], $filters['_offset'] );

		foreach ( $filters as $field => $value ) {
			if ( is_array( $value ) ) {
				$query->whereIn( $field, $value );
			} else {
				$query->where( $field, $value );
			}
		}

		$query->orderBy( (string) $order_by, 'DESC' === $order_direction ? 'DESC' : 'ASC' );

		if ( null !== $limit ) {
			$query->limit( (int) $limit );
		}

		if ( null !== $offset ) {
			$query->offset( (int) $offset );
		}

		return $query;
	}

	/**
	 * @param array<string, mixed> $data Raw data.
	 * @return array<string, mixed>
	 */
	protected function prepare_data( array $data ): array {
		if ( array() === $this->fillable ) {
			return $data;
		}

		$prepared = array();
		foreach ( $this->fillable as $field ) {
			if ( array_key_exists( $field, $data ) ) {
				$prepared[ $field ] = $data[ $field ];
			}
		}

		return $prepared;
	}

	/**
	 * @param array<string, mixed> $data Data to serialize.
	 * @return array<string, mixed>
	 */
	protected function serialize_data( array $data ): array {
		foreach ( $this->serializable as $field ) {
			if ( isset( $data[ $field ] ) && ( is_array( $data[ $field ] ) || is_object( $data[ $field ] ) ) ) {
				$data[ $field ] = maybe_serialize( $data[ $field ] );
			}
		}

		return $data;
	}

	/**
	 * @param array<string, mixed> $data Data to unserialize.
	 * @return array<string, mixed>
	 */
	protected function unserialize_data( array $data ): array {
		foreach ( $this->serializable as $field ) {
			if ( isset( $data[ $field ] ) ) {
				$data[ $field ] = maybe_unserialize( $data[ $field ] );
			}
		}

		return $data;
	}

	public function get_table(): string {
		return $this->table;
	}
}
