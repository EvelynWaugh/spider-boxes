<?php
/**
 * Component Type Repository
 *
 * @package SpiderBoxes\Database\Repositories
 */

namespace SpiderBoxes\Database\Repositories;

use SpiderBoxes\Database\Repositories\BaseRepository;
use SpiderBoxes\Database\DatabaseManager;
use StellarWP\DB\DB;

/**
 * Component Type Repository Class
 */
class ComponentTypeRepository extends BaseRepository {

	/**
	 * Table name
	 *
	 * @var string
	 */
	protected $table = 'spider_boxes_component_types';

	/**
	 * Serializable fields
	 *
	 * @var array
	 */
	protected $serializable = array( 'settings', 'config_fields' );

	/**
	 * Fillable fields
	 *
	 * @var array
	 */
	protected $fillable = array(
		'type',
		'name',
		'description',
		'class_name',
		'config_fields',
		'settings',
		'is_active',
		'created_at',
		'updated_at',
	);

	/**
	 * Get all component types
	 *
	 * @param array $filters Optional filters.
	 * @return array
	 */
	public function all( $filters = array() ) {
		try {
			$query = DB::table( $this->table );

			// Apply filters.
			$query = $this->apply_filters( $query, $filters );

			$results = $query->get();

			if ( empty( $results ) ) {
				return array();
			}

			// Unserialize data.
			$component_types = array();
			foreach ( $results as $row ) {
				$component_types[] = $this->unserialize_data( (array) $row );
			}

			return $component_types;
		} catch ( \Exception $e ) {
			return array();
		}
	}

	/**
	 * Create a new component type
	 *
	 * @param array $data Component type data.
	 * @return bool|int
	 */
	public function create( $data ) {
		try {
			$prepared_data = $this->prepare_data( $data );
			$prepared_data = $this->serialize_data( $prepared_data );

			$result = DB::table( $this->table )->insert( $prepared_data );

			return $result;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Update a component type
	 *
	 * @param mixed $id Component type ID.
	 * @param array $data Updated data.
	 * @return bool
	 */
	public function update( $id, $data ) {
		try {
			$prepared_data = $this->prepare_data( $data );
			$prepared_data = $this->serialize_data( $prepared_data );

			$result = DB::table( $this->table )
				->where( 'id', $id )
				->update( $prepared_data );

			return $result !== false;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Delete a component type
	 *
	 * @param mixed $id Component type ID.
	 * @return bool
	 */
	public function delete( $id ) {
		try {
			$result = DB::table( $this->table )
				->where( 'id', $id )
				->delete();

			return $result !== false;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Find component type by type
	 *
	 * @param string $type Component type.
	 * @return array|null
	 */
	public function find_by_type( $type ) {
		return $this->find_by( 'type', $type );
	}

	/**
	 * Get active component types
	 *
	 * @return array
	 */
	public function get_active() {
		return $this->all( array( 'is_active' => 1 ) );
	}

	/**
	 * Register component type (upsert operation)
	 *
	 * @param array $component_type_data Component type data.
	 * @return bool
	 */
	public function register( $component_type_data ) {
		$existing = $this->find_by_type( $component_type_data['type'] );

		if ( $existing ) {
			return $this->update( $existing['id'], $component_type_data );
		} else {
			$result = $this->create( $component_type_data );
			return $result !== false;
		}
	}
}
