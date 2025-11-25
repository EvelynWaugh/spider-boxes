<?php
/**
 * Section Repository
 *
 * @package SpiderBoxes\Database\Repositories
 */

namespace SpiderBoxes\Database\Repositories;

use SpiderBoxes\Database\Repositories\BaseRepository;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Models\Section;
use StellarWP\DB\DB;
use Illuminate\Support\Collection;

/**
 * Section Repository Class
 */
class SectionRepository extends BaseRepository {

	/**
	 * Table name
	 *
	 * @var string
	 */
	protected $table = 'spider_boxes_sections';

	/**
	 * Serializable fields
	 *
	 * @var array
	 */
	protected $serializable = array( 'settings' );

	/**
	 * Fillable fields
	 *
	 * @var array
	 */
	protected $fillable = array(
		'type',
		'name',
		'title',
		'description',
		'context',
		'screen',
		'settings',
		'created_at',
		'updated_at',
	);

	/**
	 * Get database columns (what actually exists in DB)
	 *
	 * @return array
	 */
	public function get_database_columns() {
		return $this->fillable;
	}

	/**
	 * Get all sections as raw data (using DatabaseManager for compatibility)
	 *
	 * @param array $criteria Query criteria.
	 * @return array
	 */
	public function all( $criteria = array() ) {
		$context = $criteria['context'] ?? '';
		$screen  = $criteria['screen'] ?? '';

		// Use existing DatabaseManager method for consistency.
		try {
			return DatabaseManager::get_all_sections( $context, $screen );
		} catch ( \Exception $e ) {
			return array();
		}
	}

	/**
	 * Get all sections as Section model instances
	 *
	 * @param array $criteria Query criteria.
	 * @return Collection<Section>
	 */
	public function all_as_models( $criteria = array() ) {
		$raw_sections = $this->all( $criteria );

		$models = collect();

		foreach ( $raw_sections as $section_data ) {
			try {
				$models->push( Section::from_database( $section_data ) );
			} catch ( \Exception $e ) {
				continue;
			}
		}

		return apply_filters( 'spider_boxes_sections_as_models', $models, $criteria );
	}

	/**
	 * Prepare data for database storage
	 * Moves non-database fields into settings
	 *
	 * @param array $data Raw section data.
	 * @return array Prepared data for database.
	 */
	public function prepare_for_database( array $data ) {
		$db_data  = array();
		$settings = $data['settings'] ?? array();

		// Separate database fields from settings fields.
		foreach ( $data as $key => $value ) {
			if ( in_array( $key, $this->get_database_columns(), true ) ) {
				$db_data[ $key ] = $value;
			} else {
				// Move non-database fields to settings.
				$settings[ $key ] = $value;
			}
		}

		// Store settings as serialized data.
		$db_data['settings'] = $settings;

		// Serialize fields that need serialization.
		$db_data = $this->serialize_data( $db_data );

		return apply_filters( 'spider_boxes_prepare_section_for_database', $db_data, $data );
	}

	/**
	 * Prepare data from database for model
	 * Extracts settings into individual fields
	 *
	 * @param array $db_data Raw database data.
	 * @return array Prepared data for model.
	 */
	public function prepare_from_database( array $db_data ) {
		// Unserialize serializable fields.
		foreach ( $this->serializable as $field ) {
			if ( isset( $db_data[ $field ] ) ) {
				$db_data[ $field ] = maybe_unserialize( $db_data[ $field ] );
			}
		}

		// Extract settings into individual fields.
		$settings = $db_data['settings'] ?? array();
		if ( is_array( $settings ) ) {
			foreach ( $settings as $key => $value ) {
				$db_data[ $key ] = $value;
			}
		}

		// Clean up - keep settings as original for reference.
		$db_data['_original_settings'] = $settings;

		return apply_filters( 'spider_boxes_prepare_section_from_database', $db_data, $settings );
	}

	/**
	 * Get section by name
	 *
	 * @param string $name Section name.
	 * @return array|null
	 */
	public function find_by_name( $name ) {
		return $this->find_by( 'name', $name );
	}

	/**
	 * Find section by ID (using DatabaseManager for compatibility)
	 *
	 * @param int|string $id Section ID.
	 * @return array|null
	 */
	public function find( $id ) {
		try {
			$result = DatabaseManager::get_section_config( $id );
			return apply_filters( 'spider_boxes_find_section', $result, $id );
		} catch ( \Exception $e ) {
			return null;
		}
	}

	/**
	 * Find section by ID and return as model
	 *
	 * @param int|string $id Section ID.
	 * @return Section|null
	 */
	public function find_as_model( $id ) {
		$section_data = $this->find( $id );

		if ( ! $section_data ) {
			return null;
		}

		try {
			return Section::from_database( $section_data );
		} catch ( \Exception $e ) {
			return null;
		}
	}

	/**
	 * Get sections by context
	 *
	 * @param string $context Context value.
	 * @return array
	 */
	public function get_by_context( $context ) {
		return $this->all( array( 'context' => $context ) );
	}

	/**
	 * Get sections by context as models
	 *
	 * @param string $context Context value.
	 * @return Collection<Section>
	 */
	public function get_by_context_as_models( $context ) {
		return $this->all_as_models( array( 'context' => $context ) );
	}

	/**
	 * Get sections by screen
	 *
	 * @param string $screen Screen value.
	 * @return array
	 */
	public function get_by_screen( $screen ) {
		return $this->all( array( 'screen' => $screen ) );
	}

	/**
	 * Get sections by screen as models
	 *
	 * @param string $screen Screen value.
	 * @return Collection<Section>
	 */
	public function get_by_screen_as_models( $screen ) {
		return $this->all_as_models( array( 'screen' => $screen ) );
	}

	/**
	 * Get sections by type
	 *
	 * @param string $type Section type.
	 * @return array
	 */
	public function get_by_type( $type ) {
		return $this->all( array( 'type' => $type ) );
	}

	/**
	 * Get sections by type as models
	 *
	 * @param string $type Section type.
	 * @return Collection<Section>
	 */
	public function get_by_type_as_models( $type ) {
		return $this->all_as_models( array( 'type' => $type ) );
	}

	/**
	 * Search sections
	 *
	 * @param string $search Search term.
	 * @return array
	 */
	public function search( $search ) {
		$all_sections = $this->all();
		$results      = array();

		foreach ( $all_sections as $section ) {
			if ( stripos( $section['title'], $search ) !== false ||
				stripos( $section['description'], $search ) !== false ||
				stripos( $section['type'], $search ) !== false ) {
				$results[] = $section;
			}
		}

		return $results;
	}

	/**
	 * Search sections and return as models
	 *
	 * @param string $search Search term.
	 * @return Collection<Section>
	 */
	public function search_as_models( $search ) {
		$raw_sections = $this->search( $search );
		$models       = collect();

		foreach ( $raw_sections as $section_data ) {
			try {
				$models->push( Section::from_database( $section_data ) );
			} catch ( \Exception $e ) {
				continue;
			}
		}

		return $models;
	}

	/**
	 * Get section config (alias for find for compatibility)
	 *
	 * @param string $section_id Section ID.
	 * @return array|null
	 */
	public function get_config( $section_id ) {
		return $this->find( $section_id );
	}

	/**
	 * Save section config (using DatabaseManager for compatibility)
	 *
	 * @param string $section_id Section ID.
	 * @param array  $config Section configuration.
	 * @return bool
	 */
	public function save_config( $section_id, $config ) {
		try {
			return DatabaseManager::save_section_config( $section_id, $config );
		} catch ( \Exception $e ) {
			return false;
		}
	}

	/**
	 * Create section from model
	 *
	 * @param Section $section Section model.
	 * @return int|false
	 */
	public function create_from_model( Section $section ) {
		$data   = $section->to_database();
		$result = $this->save_config( $section->get_attribute( 'id' ), $data );
		return $result;
	}

	/**
	 * Update section from model
	 *
	 * @param Section $section Section model.
	 * @return bool
	 */
	public function update_from_model( Section $section ) {
		$data = $section->to_database();
		return $this->save_config( $section->get_attribute( 'id' ), $data );
	}

	/**
	 * Get sections where field value is in array (for relationships)
	 *
	 * @param string $field Field name.
	 * @param array  $values Array of values.
	 * @return array
	 */
	public function where_in( $field, $values ) {
		$all_sections = $this->all();
		$results      = array();

		foreach ( $all_sections as $section ) {
			if ( isset( $section[ $field ] ) && in_array( $section[ $field ], $values, true ) ) {
				$results[] = $section;
			}
		}

		return $results;
	}

	/**
	 * Get sections where field value is in array as models
	 *
	 * @param string $field Field name.
	 * @param array  $values Array of values.
	 * @return Collection<Section>
	 */
	public function where_in_as_models( $field, $values ) {
		$raw_sections = $this->where_in( $field, $values );
		$models       = collect();

		foreach ( $raw_sections as $section_data ) {
			try {
				$models->push( Section::from_database( $section_data ) );
			} catch ( \Exception $e ) {
				continue;
			}
		}

		return $models;
	}

	/**
	 * Paginate sections
	 *
	 * @param array $criteria Query criteria.
	 * @param int   $page Page number.
	 * @param int   $per_page Items per page.
	 * @return array
	 */
	public function paginate( $criteria = array(), $page = 1, $per_page = 20 ) {
		$all_sections = $this->all( $criteria );
		$total        = count( $all_sections );
		$offset       = ( $page - 1 ) * $per_page;
		$sections     = array_slice( $all_sections, $offset, $per_page );

		return array(
			'data'         => $sections,
			'total'        => $total,
			'per_page'     => $per_page,
			'current_page' => $page,
			'last_page'    => ceil( $total / $per_page ),
		);
	}

	/**
	 * Paginate sections as models
	 *
	 * @param array $criteria Query criteria.
	 * @param int   $page Page number.
	 * @param int   $per_page Items per page.
	 * @return array
	 */
	public function paginate_as_models( $criteria = array(), $page = 1, $per_page = 20 ) {
		$pagination = $this->paginate( $criteria, $page, $per_page );
		$models     = collect();

		foreach ( $pagination['data'] as $section_data ) {
			try {
				$models->push( Section::from_database( $section_data ) );
			} catch ( \Exception $e ) {
				continue;
			}
		}

		$pagination['data'] = $models;
		return $pagination;
	}
}
