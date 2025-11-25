<?php
/**
 * Component Model
 *
 * @package SpiderBoxes\Database\Models
 */

namespace SpiderBoxes\Database\Models;

use SpiderBoxes\Database\Traits\HasTimestamps;
use SpiderBoxes\Database\Traits\Serializable;
use SpiderBoxes\Database\Traits\Validatable;
use SpiderBoxes\Database\Contracts\ModelInterface;
use Illuminate\Support\Collection;

/**
 * Component Model Class
 */
class Component implements ModelInterface {

	use HasTimestamps;
	use Serializable;
	use Validatable;

	/**
	 * Model attributes
	 *
	 * @var array
	 */
	protected $attributes = array();

	/**
	 * Original attributes (for dirty checking)
	 *
	 * @var array
	 */
	protected $original = array();

	/**
	 * Fillable attributes (matching your ComponentRegistry structure)
	 *
	 * @var array
	 */
	protected $fillable = array(
		'type',
		'title',
		'description',
		'context',
		'settings',
		'components',
		'children',
		'class',
		'icon',
		'category',
		'is_active',
	);

	/**
	 * Serializable attributes
	 *
	 * @var array
	 */
	protected $serializable = array(
		'settings',
		'components',
		'children',
	);

	/**
	 * Boolean attributes
	 *
	 * @var array
	 */
	protected $boolean = array(
		'is_active',
	);

	/**
	 * Validation rules
	 *
	 * @var array
	 */
	protected $validation_rules = array(
		'type'  => 'required|string|component_type_exists',
		'title' => 'required|string|max:255',
	);

	/**
	 * Default values (matching your ComponentRegistry defaults)
	 *
	 * @var array
	 */
	protected $defaults = array(
		'type'        => 'row',
		'title'       => '',
		'description' => '',
		'context'     => 'default',
		'settings'    => array(),
		'components'  => array(),
		'children'    => array(),
		'class'       => '',
		'icon'        => '',
		'category'    => 'layout',
		'is_active'   => true,
	);

	/**
	 * Constructor
	 *
	 * @param array $attributes Initial attributes.
	 */
	public function __construct( array $attributes = array() ) {
		$this->fill( $attributes );
		$this->apply_defaults();
		$this->sync_original();
	}

	/**
	 * Get database columns (what actually exists in database)
	 *
	 * @return array
	 */
	protected function get_database_columns() {
		return array(
			'id',
			'type',
			'name',
			'title',
			'description',
			'context',
			'settings',
			'is_active',
			'created_at',
			'updated_at',
		);
	}

	/**
	 * Create new component instance
	 *
	 * @param array $attributes Component attributes.
	 * @return static
	 */
	public static function create( array $attributes = array() ) {
		return new static( $attributes );
	}

	/**
	 * Create component from database row
	 *
	 * @param array $row Database row.
	 * @return static
	 */
	public static function from_database( array $row ) {
		$repository    = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		$prepared_data = $repository->prepare_from_database( $row );

		$instance = new static();
		$instance->fill( $prepared_data );
		$instance->sync_original();

		return $instance;
	}

	/**
	 * Create component from registry configuration
	 *
	 * @param string $component_id Component ID.
	 * @param array  $config Component configuration.
	 * @return static
	 */
	public static function from_registry( $component_id, array $config ) {
		$config['id'] = $component_id;
		$instance     = new static( $config );
		$instance->sync_original();

		return $instance;
	}

	/**
	 * Fill the model with attributes
	 *
	 * @param array $attributes Attributes to fill.
	 * @return $this
	 */
	public function fill( array $attributes ) {
		foreach ( $attributes as $key => $value ) {
			if ( $this->is_fillable( $key ) ) {
				$this->set_attribute( $key, $value );
			}
		}

		return $this;
	}

	/**
	 * Set an attribute value
	 *
	 * @param string $key Attribute key.
	 * @param mixed  $value Attribute value.
	 * @return $this
	 */
	public function set_attribute( $key, $value ) {
		// Handle boolean conversion
		if ( in_array( $key, $this->boolean, true ) ) {
			$value = (bool) $value;
		}

		$this->attributes[ $key ] = $value;
		return $this;
	}

	/**
	 * Get an attribute value
	 *
	 * @param string $key Attribute key.
	 * @param mixed  $default Default value.
	 * @return mixed
	 */
	public function get_attribute( $key, $default = null ) {
		return $this->attributes[ $key ] ?? $default;
	}

	/**
	 * Check if an attribute is fillable
	 *
	 * @param string $key Attribute key.
	 * @return bool
	 */
	public function is_fillable( $key ) {
		return in_array( $key, $this->fillable, true );
	}

	/**
	 * Apply default values
	 *
	 * @return $this
	 */
	public function apply_defaults() {
		foreach ( $this->defaults as $key => $default_value ) {
			if ( ! isset( $this->attributes[ $key ] ) ) {
				$this->attributes[ $key ] = $default_value;
			}
		}

		return $this;
	}

	/**
	 * Convert to component configuration array
	 *
	 * @return array
	 */
	public function to_config() {
		$config = $this->to_array();

		// Remove database-specific fields
		unset( $config['created_at'] );
		unset( $config['updated_at'] );
		unset( $config['_original_settings'] );

		return apply_filters( 'spider_boxes_component_to_config', $config, $this );
	}

	/**
	 * Convert to array
	 *
	 * @return array
	 */
	public function to_array() {
		return $this->attributes;
	}

	/**
	 * Convert to JSON
	 *
	 * @return string
	 */
	public function to_json() {
		return wp_json_encode( $this->to_array() );
	}

	/**
	 * Convert to database format
	 *
	 * @return array
	 */
	public function to_database() {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		return $repository->prepare_for_database( $this->attributes );
	}

	/**
	 * Get component type configuration
	 *
	 * @return array|null
	 */
	public function get_component_type_config() {
		$component_registry = spider_boxes()->get_container()->get( 'componentRegistry' );
		$component_types    = $component_registry->get_component_types();

		return $component_types[ $this->get_attribute( 'type' ) ] ?? null;
	}

	/**
	 * Get component instance for rendering
	 *
	 * @return object|null
	 */
	public function get_component_instance() {
		$type_config = $this->get_component_type_config();

		if ( ! $type_config || ! isset( $type_config['class_name'] ) || ! class_exists( $type_config['class_name'] ) ) {
			return null;
		}

		return new $type_config['class_name']( $this->get_attribute( 'id' ), $this->to_config() );
	}

	/**
	 * Render the component
	 *
	 * @param array $values Component values.
	 * @param array $context Render context.
	 * @return string
	 */
	public function render( $values = array(), $context = array() ) {
		$instance = $this->get_component_instance();

		if ( ! $instance || ! method_exists( $instance, 'render' ) ) {
			return '';
		}

		return $instance->render( $values );
	}

	/**
	 * Save component to database
	 *
	 * @return bool
	 */
	public function save() {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );

		if ( $this->get_attribute( 'id' ) ) {
			// Update existing
			$result = $repository->update_from_model( $this );
		} else {
			// Create new
			$result = $repository->create_from_model( $this );
			if ( $result ) {
				$this->set_attribute( 'id', $result );
			}
		}

		if ( $result ) {
			$this->sync_original();
		}

		return (bool) $result;
	}

	/**
	 * Delete component from database
	 *
	 * @return bool
	 */
	public function delete() {
		if ( ! $this->get_attribute( 'id' ) ) {
			return false;
		}

		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		return $repository->delete( $this->get_attribute( 'id' ) );
	}

	/**
	 * Refresh component from database
	 *
	 * @return $this
	 */
	public function refresh() {
		if ( ! $this->get_attribute( 'id' ) ) {
			return $this;
		}

		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		$fresh_data = $repository->find( $this->get_attribute( 'id' ) );

		if ( $fresh_data ) {
			$this->fill( $fresh_data );
			$this->sync_original();
		}

		return $this;
	}

	/**
	 * Create and save component
	 *
	 * @param array $attributes Component attributes.
	 * @return static|false
	 */
	public static function create_and_save( array $attributes = array() ) {
		$component = static::create( $attributes );

		if ( $component->save() ) {
			return $component;
		}

		return false;
	}

	/**
	 * Get all components
	 *
	 * @param array $criteria Query criteria.
	 * @return Collection<static>
	 */
	public static function all( array $criteria = array() ) {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		return $repository->all_as_models( $criteria );
	}

	/**
	 * Find component by ID
	 *
	 * @param int|string $id Component ID.
	 * @return static|null
	 */
	public static function find( $id ) {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		return $repository->find_as_model( $id );
	}

	/**
	 * Search components
	 *
	 * @param string $search Search term.
	 * @return Collection<static>
	 */
	public static function search( $search ) {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		return $repository->search_as_models( $search );
	}

	/**
	 * Get child components
	 *
	 * @return Collection<static>
	 */
	public function get_child_components() {
		$children = $this->get_attribute( 'children', array() );

		if ( empty( $children ) ) {
			return collect();
		}

		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		return $repository->where_in_as_models( 'id', $children );
	}

	/**
	 * Add child component
	 *
	 * @param string|static $component_id Component ID or Component instance.
	 * @return $this
	 */
	public function add_child( $component_id ) {
		if ( $component_id instanceof static ) {
			$component_id = $component_id->get_attribute( 'id' );
		}

		$children   = $this->get_attribute( 'children', array() );
		$children[] = $component_id;
		$this->set_attribute( 'children', array_unique( $children ) );

		return $this;
	}

	/**
	 * Remove child component
	 *
	 * @param string|static $component_id Component ID or Component instance.
	 * @return $this
	 */
	public function remove_child( $component_id ) {
		if ( $component_id instanceof static ) {
			$component_id = $component_id->get_attribute( 'id' );
		}

		$children = $this->get_attribute( 'children', array() );
		$children = array_diff( $children, array( $component_id ) );
		$this->set_attribute( 'children', array_values( $children ) );

		return $this;
	}

	/**
	 * Register with component registry
	 *
	 * @param string $component_id Component ID to register with.
	 * @return bool
	 */
	public function register_with_registry( $component_id ) {
		$component_registry = spider_boxes()->get_container()->get( 'componentRegistry' );
		return $component_registry->register_component( $component_id, $this->to_config() );
	}

	/**
	 * Clone component with optional overrides
	 *
	 * @param array $overrides Attribute overrides.
	 * @return static
	 */
	public function clone( array $overrides = array() ) {
		$attributes = $this->to_array();
		unset( $attributes['id'] ); // Remove ID to create new component

		$attributes = array_merge( $attributes, $overrides );

		return static::create( $attributes );
	}

	/**
	 * Check if component has been modified
	 *
	 * @return bool
	 */
	public function is_dirty() {
		return $this->attributes !== $this->original;
	}

	/**
	 * Get dirty attributes
	 *
	 * @return array
	 */
	public function get_dirty() {
		$dirty = array();

		foreach ( $this->attributes as $key => $value ) {
			if ( ! isset( $this->original[ $key ] ) || $this->original[ $key ] !== $value ) {
				$dirty[ $key ] = $value;
			}
		}

		return $dirty;
	}

	/**
	 * Sync original attributes
	 *
	 * @return $this
	 */
	public function sync_original() {
		$this->original = $this->attributes;
		return $this;
	}

	/**
	 * Check if component is valid
	 *
	 * @return bool
	 */
	public function is_valid() {
		return $this->validate( $this->attributes );
	}

	/**
	 * Get custom validation rules for this component type
	 *
	 * @return array
	 */
	protected function get_custom_validation_rules() {
		$type = $this->get_attribute( 'type' );
		return apply_filters( "spider_boxes_component_validation_rules_{$type}", array(), $this );
	}

	/**
	 * Magic getter
	 *
	 * @param string $key Attribute key.
	 * @return mixed
	 */
	public function __get( $key ) {
		return $this->get_attribute( $key );
	}

	/**
	 * Magic setter
	 *
	 * @param string $key Attribute key.
	 * @param mixed  $value Attribute value.
	 */
	public function __set( $key, $value ) {
		$this->set_attribute( $key, $value );
	}

	/**
	 * Magic isset
	 *
	 * @param string $key Attribute key.
	 * @return bool
	 */
	public function __isset( $key ) {
		return isset( $this->attributes[ $key ] );
	}

	/**
	 * Magic toString
	 *
	 * @return string
	 */
	public function __toString() {
		return $this->to_json();
	}
}
