<?php
/**
 * Section Type Repository
 *
 * @package SpiderBoxes\Database\Repositories
 */

namespace SpiderBoxes\Database\Repositories;

use SpiderBoxes\Database\Repositories\BaseRepository;
use SpiderBoxes\Database\DatabaseManager;
use StellarWP\DB\DB;

/**
 * Section Type Repository Class
 */
class SectionTypeRepository extends BaseRepository {

	/**
	 * Table name
	 *
	 * @var string
	 */
	protected $table = 'spider_boxes_section_types';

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
	 * Get all section types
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
			$section_types = array();
			foreach ( $results as $row ) {
				$section_types[] = $this->unserialize_data( (array) $row );
			}

			return $section_types;
		} catch ( \Exception $e ) {
			return array();
		}
	}

	/**
	 * Create a new section type
	 *
	 * @param array $data Section type data.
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
	 * Update a section type
	 *
	 * @param mixed $id Section type ID.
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

			return false !== $result;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Delete a section type
	 *
	 * @param mixed $id Section type ID.
	 * @return bool
	 */
	public function delete( $id ) {
		try {
			$result = DB::table( $this->table )
				->where( 'id', $id )
				->delete();

			return false !== $result;
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Find section type by type
	 *
	 * @param string $type Section type.
	 * @return array|null
	 */
	public function find_by_type( $type ) {
		return $this->find_by( 'type', $type );
	}

	/**
	 * Get active section types
	 *
	 * @return array
	 */
	public function get_active() {
		return $this->all( array( 'is_active' => 1 ) );
	}

	/**
	 * Register section type (upsert operation)
	 *
	 * @param array $section_type_data Section type data.
	 * @return bool
	 */
	public function register( $section_type_data ) {
		$existing = $this->find_by_type( $section_type_data['type'] );

		if ( $existing ) {
			return $this->update( $existing['id'], $section_type_data );
		} else {
			$result = $this->create( $section_type_data );
			return false !== $result;
		}
	}
}
