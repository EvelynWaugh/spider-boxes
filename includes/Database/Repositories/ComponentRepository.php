<?php
/**
 * Component Repository
 *
 * @package SpiderBoxes\Database\Repositories
 */

namespace SpiderBoxes\Database\Repositories;

use SpiderBoxes\Database\Repositories\BaseRepository;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Models\Component;
use StellarWP\DB\DB;
use Illuminate\Support\Collection;

/**
 * Component Repository Class
 */
class ComponentRepository extends BaseRepository {

	/**
	 * Table name
	 *
	 * @var string
	 */
	protected $table = 'spider_boxes_components';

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
	 * Get all components as raw data (using DatabaseManager for compatibility)
	 *
	 * @param array $criteria Query criteria.
	 * @return array
	 */
	public function all( $criteria = array() ) {
		$context = $criteria['context'] ?? '';

		// Use existing DatabaseManager method for consistency.
		try {
			return DatabaseManager::get_all_components( $context );
		} catch ( \Exception $e ) {
			error_log( 'Spider Boxes Component Repository Error: ' . $e->getMessage() );
			return array();
		}
	}

	/**
	 * Get all components as Component model instances
	 *
	 * @param array $criteria Query criteria.
	 * @return Collection<Component>
	 */
	public function all_as_models( $criteria = array() ) {
		$raw_components = $this->all( $criteria );

		$models = collect();

		foreach ( $raw_components as $component_data ) {
			try {
				$models->push( Component::from_database( $component_data ) );
			} catch ( \Exception $e ) {
				error_log( 'Spider Boxes Component Model Creation Error: ' . $e->getMessage() );
				continue;
			}
		}

		return apply_filters( 'spider_boxes_components_as_models', $models, $criteria );
	}

	/**
	 * Prepare data for database storage
	 * Moves non-database fields into settings
	 *
	 * @param array $data Raw component data.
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

		return apply_filters( 'spider_boxes_prepare_component_for_database', $db_data, $data );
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

		return apply_filters( 'spider_boxes_prepare_component_from_database', $db_data, $settings );
	}

	/**
	 * Get component by name
	 *
	 * @param string $name Component name.
	 * @return array|null
	 */
	public function find_by_name( $name ) {
		return $this->find_by( 'name', $name );
	}

	/**
	 * Find component by ID (using DatabaseManager for compatibility)
	 *
	 * @param int|string $id Component ID.
	 * @return array|null
	 */
	public function find( $id ) {
		try {
			$result = DatabaseManager::get_component_config( $id );
			return apply_filters( 'spider_boxes_find_component', $result, $id );
		} catch ( \Exception $e ) {
			error_log( 'Spider Boxes Component Repository Find Error: ' . $e->getMessage() );
			return null;
		}
	}

	/**
	 * Find component by ID and return as model
	 *
	 * @param int|string $id Component ID.
	 * @return Component|null
	 */
	public function find_as_model( $id ) {
		$component_data = $this->find( $id );

		if ( ! $component_data ) {
			return null;
		}

		try {
			return Component::from_database( $component_data );
		} catch ( \Exception $e ) {
			error_log( 'Spider Boxes Component Model Creation Error: ' . $e->getMessage() );
			return null;
		}
	}

	/**
	 * Get components by context
	 *
	 * @param string $context Context value.
	 * @return array
	 */
	public function get_by_context( $context ) {
		return $this->all( array( 'context' => $context ) );
	}

	/**
	 * Get components by context as models
	 *
	 * @param string $context Context value.
	 * @return Collection<Component>
	 */
	public function get_by_context_as_models( $context ) {
		return $this->all_as_models( array( 'context' => $context ) );
	}

	/**
	 * Get components by type
	 *
	 * @param string $type Component type.
	 * @return array
	 */
	public function get_by_type( $type ) {
		return $this->all( array( 'type' => $type ) );
	}

	/**
	 * Get components by type as models
	 *
	 * @param string $type Component type.
	 * @return Collection<Component>
	 */
	public function get_by_type_as_models( $type ) {
		return $this->all_as_models( array( 'type' => $type ) );
	}

	/**
	 * Search components
	 *
	 * @param string $search Search term.
	 * @return array
	 */
	public function search( $search ) {
		$all_components = $this->all();
		$results        = array();

		foreach ( $all_components as $component ) {
			if ( stripos( $component['title'], $search ) !== false ||
				stripos( $component['description'], $search ) !== false ||
				stripos( $component['type'], $search ) !== false ) {
				$results[] = $component;
			}
		}

		return $results;
	}

	/**
	 * Search components and return as models
	 *
	 * @param string $search Search term.
	 * @return Collection<Component>
	 */
	public function search_as_models( $search ) {
		$raw_components = $this->search( $search );
		$models         = collect();

		foreach ( $raw_components as $component_data ) {
			try {
				$models->push( Component::from_database( $component_data ) );
			} catch ( \Exception $e ) {
				error_log( 'Spider Boxes Component Model Creation Error: ' . $e->getMessage() );
				continue;
			}
		}

		return $models;
	}

	/**
	 * Get component config (alias for find for compatibility)
	 *
	 * @param string $component_id Component ID.
	 * @return array|null
	 */
	public function get_config( $component_id ) {
		return $this->find( $component_id );
	}

	/**
	 * Save component config (using DatabaseManager for compatibility)
	 *
	 * @param string $component_id Component ID.
	 * @param array  $config Component configuration.
	 * @return bool
	 */
	public function save_config( $component_id, $config ) {
		try {
			return DatabaseManager::save_component_config( $component_id, $config );
		} catch ( \Exception $e ) {
			error_log( 'Spider Boxes Component Repository Save Error: ' . $e->getMessage() );
			return false;
		}
	}

	/**
	 * Create component from model
	 *
	 * @param Component $component Component model.
	 * @return int|false
	 */
	public function create_from_model( Component $component ) {
		$data   = $component->to_database();
		$result = $this->save_config( $component->get_attribute( 'id' ), $data );
		return $result;
	}

	/**
	 * Update component from model
	 *
	 * @param Component $component Component model.
	 * @return bool
	 */
	public function update_from_model( Component $component ) {
		$data = $component->to_database();
		return $this->save_config( $component->get_attribute( 'id' ), $data );
	}

	/**
	 * Get components where field value is in array (for relationships)
	 *
	 * @param string $field Field name.
	 * @param array  $values Array of values.
	 * @return array
	 */
	public function where_in( $field, $values ) {
		$all_components = $this->all();
		$results        = array();

		foreach ( $all_components as $component ) {
			if ( isset( $component[ $field ] ) && in_array( $component[ $field ], $values, true ) ) {
				$results[] = $component;
			}
		}

		return $results;
	}

	/**
	 * Get components where field value is in array as models
	 *
	 * @param string $field Field name.
	 * @param array  $values Array of values.
	 * @return Collection<Component>
	 */
	public function where_in_as_models( $field, $values ) {
		$raw_components = $this->where_in( $field, $values );
		$models         = collect();

		foreach ( $raw_components as $component_data ) {
			try {
				$models->push( Component::from_database( $component_data ) );
			} catch ( \Exception $e ) {
				error_log( 'Spider Boxes Component Model Creation Error: ' . $e->getMessage() );
				continue;
			}
		}

		return $models;
	}

	/**
	 * Paginate components
	 *
	 * @param array $criteria Query criteria.
	 * @param int   $page Page number.
	 * @param int   $per_page Items per page.
	 * @return array
	 */
	public function paginate( $criteria = array(), $page = 1, $per_page = 20 ) {
		$all_components = $this->all( $criteria );
		$total          = count( $all_components );
		$offset         = ( $page - 1 ) * $per_page;
		$components     = array_slice( $all_components, $offset, $per_page );

		return array(
			'data'         => $components,
			'total'        => $total,
			'per_page'     => $per_page,
			'current_page' => $page,
			'last_page'    => ceil( $total / $per_page ),
		);
	}

	/**
	 * Paginate components as models
	 *
	 * @param array $criteria Query criteria.
	 * @param int   $page Page number.
	 * @param int   $per_page Items per page.
	 * @return array
	 */
	public function paginate_as_models( $criteria = array(), $page = 1, $per_page = 20 ) {
		$pagination = $this->paginate( $criteria, $page, $per_page );
		$models     = collect();

		foreach ( $pagination['data'] as $component_data ) {
			try {
				$models->push( Component::from_database( $component_data ) );
			} catch ( \Exception $e ) {
				error_log( 'Spider Boxes Component Model Creation Error: ' . $e->getMessage() );
				continue;
			}
		}

		$pagination['data'] = $models;
		return $pagination;
	}
}
