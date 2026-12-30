<?php
/**
 * Custom meta repository.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

use StellarWP\DB\DB;

class MetaRepository extends BaseRepository {

	protected string $table = 'spider_boxes_meta';

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'meta_value' );

	/**
	 * @var array<int, string>
	 */
	protected array $fillable = array(
		'object_id',
		'object_type',
		'meta_key',
		'meta_value',
		'context',
	);

	public function get_value( int $object_id, string $object_type, string $meta_key, string $context = 'default' ): mixed {
		$row = DB::table( $this->table )
			->where( 'object_id', $object_id )
			->where( 'object_type', $object_type )
			->where( 'meta_key', $meta_key )
			->where( 'context', $context )
			->get( ARRAY_A );

		if ( ! $row ) {
			return null;
		}

		return maybe_unserialize( $row['meta_value'] );
	}

	public function save_value( int $object_id, string $object_type, string $meta_key, mixed $meta_value, string $context = 'default' ): bool {
		$existing = DB::table( $this->table )
			->where( 'object_id', $object_id )
			->where( 'object_type', $object_type )
			->where( 'meta_key', $meta_key )
			->where( 'context', $context )
			->get( ARRAY_A );

		$payload = array(
			'object_id'   => $object_id,
			'object_type' => $object_type,
			'meta_key'    => $meta_key,
			'meta_value'  => maybe_serialize( $meta_value ),
			'context'     => $context,
		);

		if ( $existing ) {
			$result = DB::table( $this->table )
				->where( 'id', $existing['id'] )
				->update( $payload );
			return false !== $result;
		}

		return false !== $this->create( $payload );
	}

	public function delete_value( int $object_id, string $object_type, string $meta_key, string $context = 'default' ): bool {
		$result = DB::table( $this->table )
			->where( 'object_id', $object_id )
			->where( 'object_type', $object_type )
			->where( 'meta_key', $meta_key )
			->where( 'context', $context )
			->delete();

		return false !== $result;
	}
}
