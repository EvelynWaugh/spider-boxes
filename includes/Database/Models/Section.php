<?php
/**
 * Section Model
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
 * Section Model Class
 */
class Section implements ModelInterface {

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
	 * Fillable attributes (matching your SectionRegistry structure)
	 *
	 * @var array
	 */
	protected $fillable = array(
		'type',
		'title',
		'description',
		'context',
		'screen',
		'settings',
		'fields',
		'components',
		'class',
		'icon',
		'category',
		'priority',
		'capability',
		'is_active',
	);

	/**
	 * Serializable attributes
	 *
	 * @var array
	 */
	protected $serializable = array(
		'settings',
		'fields',
		'components',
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
	 * Numeric attributes
	 *
	 * @var array
	 */
	protected $numeric = array(
		'priority',
	);

	/**
	 * Validation rules
	 *
	 * @var array
	 */
	protected $validation_rules = array(
		'type'  => 'required|string|section_type_exists',
		'title' => 'required|string|max:255',
	);

	/**
	 * Default values (matching your SectionRegistry defaults)
	 *
	 * @var array
	 */
	protected $defaults = array(
		'type'        => 'form',
		'title'       => '',
		'description' => '',
		'context'     => 'default',
		'screen'      => '',
		'settings'    => array(),
		'fields'      => array(),
		'components'  => array(),
		'class'       => '',
		'icon'        => '',
		'category'    => 'general',
		'priority'    => 10,
		'capability'  => 'manage_options',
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
			'screen',
			'settings',
			'is_active',
			'created_at',
			'updated_at',
		);
	}

	/**
	 * Create new section instance
	 *
	 * @param array $attributes Section attributes.
	 * @return static
	 */
	public static function create( array $attributes = array() ) {
		return new static( $attributes );
	}

	/**
	 * Create section from database row
	 *
	 * @param array $row Database row.
	 * @return static
	 */
	public static function from_database( array $row ) {
		$repository    = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );
		$prepared_data = $repository->prepare_from_database( $row );

		$instance = new static();
		$instance->fill( $prepared_data );
		$instance->sync_original();

		return $instance;
	}

	/**
	 * Create section from registry configuration
	 *
	 * @param string $section_id Section ID.
	 * @param array  $config Section configuration.
	 * @return static
	 */
	public static function from_registry( $section_id, array $config ) {
		$config['id'] = $section_id;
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
		// Handle boolean conversion.
		if ( in_array( $key, $this->boolean, true ) ) {
			$value = (bool) $value;
		}

		// Handle numeric conversion.
		if ( in_array( $key, $this->numeric, true ) ) {
			$value = (int) $value;
		}

		$this->attributes[ $key ] = $value;
		return $this;
	}

	/**
	 * Get an attribute value
	 *
	 * @param string $key Attribute key.
	 * @param mixed  $default_value Default value.
	 * @return mixed
	 */
	public function get_attribute( $key, $default_value = null ) {
		return $this->attributes[ $key ] ?? $default_value;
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
	 * Convert to section configuration array
	 *
	 * @return array
	 */
	public function to_config() {
		$config = $this->to_array();

		// Remove database-specific fields.
		unset( $config['created_at'] );
		unset( $config['updated_at'] );
		unset( $config['_original_settings'] );

		return apply_filters( 'spider_boxes_section_to_config', $config, $this );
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
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );
		return $repository->prepare_for_database( $this->attributes );
	}

	/**
	 * Get section type configuration
	 *
	 * @return array|null
	 */
	public function get_section_type_config() {
		$section_registry = spider_boxes()->get_container()->get( 'sectionRegistry' );
		$section_types    = $section_registry->get_section_types();

		return $section_types[ $this->get_attribute( 'type' ) ] ?? null;
	}

	/**
	 * Get section instance for rendering
	 *
	 * @return object|null
	 */
	public function get_section_instance() {
		$type_config = $this->get_section_type_config();

		if ( ! $type_config || ! isset( $type_config['class_name'] ) || ! class_exists( $type_config['class_name'] ) ) {
			return null;
		}

		$field_registry     = spider_boxes()->get_container()->get( 'fieldRegistry' );
		$component_registry = spider_boxes()->get_container()->get( 'componentRegistry' );

		$instance = new $type_config['class_name']( $field_registry, $component_registry );
		$instance->set_config( $this->to_config() );

		return $instance;
	}

	/**
	 * Render the section
	 *
	 * @param array $values Section values.
	 * @return string
	 */
	public function render( $values = array() ) {
		$instance = $this->get_section_instance();

		if ( ! $instance || ! method_exists( $instance, 'render' ) ) {
			return '';
		}

		return $instance->render( $values );
	}

	/**
	 * Sanitize section values
	 *
	 * @param mixed $value Value to sanitize.
	 * @return mixed
	 */
	public function sanitize( $value ) {
		$instance = $this->get_section_instance();

		if ( ! $instance || ! method_exists( $instance, 'sanitize' ) ) {
			return $value;
		}

		return $instance->sanitize( $value );
	}

	/**
	 * Validate section values
	 *
	 * @param mixed $value Value to validate.
	 * @return bool|\WP_Error
	 */
	public function validate_value( $value ) {
		$instance = $this->get_section_instance();

		if ( ! $instance || ! method_exists( $instance, 'validate' ) ) {
			return true;
		}

		return $instance->validate( $value );
	}

	/**
	 * Save section to database
	 *
	 * @return bool
	 */
	public function save() {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );

		if ( $this->get_attribute( 'id' ) ) {
			// Update existing.
			$result = $repository->update_from_model( $this );
		} else {
			// Create new.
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
	 * Delete section from database
	 *
	 * @return bool
	 */
	public function delete() {
		if ( ! $this->get_attribute( 'id' ) ) {
			return false;
		}

		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );
		return $repository->delete( $this->get_attribute( 'id' ) );
	}

	/**
	 * Refresh section from database
	 *
	 * @return $this
	 */
	public function refresh() {
		if ( ! $this->get_attribute( 'id' ) ) {
			return $this;
		}

		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );
		$fresh_data = $repository->find( $this->get_attribute( 'id' ) );

		if ( $fresh_data ) {
			$this->fill( $fresh_data );
			$this->sync_original();
		}

		return $this;
	}

	/**
	 * Create and save section
	 *
	 * @param array $attributes Section attributes.
	 * @return static|false
	 */
	public static function create_and_save( array $attributes = array() ) {
		$section = static::create( $attributes );

		if ( $section->save() ) {
			return $section;
		}

		return false;
	}

	/**
	 * Get all sections
	 *
	 * @param array $criteria Query criteria.
	 * @return Collection<static>
	 */
	public static function all( array $criteria = array() ) {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );
		return $repository->all_as_models( $criteria );
	}

	/**
	 * Find section by ID
	 *
	 * @param int|string $id Section ID.
	 * @return static|null
	 */
	public static function find( $id ) {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );
		return $repository->find_as_model( $id );
	}

	/**
	 * Search sections
	 *
	 * @param string $search Search term.
	 * @return Collection<static>
	 */
	public static function search( $search ) {
		$repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\SectionRepository' );
		return $repository->search_as_models( $search );
	}

	/**
	 * Get section fields
	 *
	 * @return Collection<Field>
	 */
	public function get_fields() {
		$field_ids = $this->get_attribute( 'fields', array() );

		if ( empty( $field_ids ) ) {
			return collect();
		}

		$field_repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\FieldRepository' );
		return $field_repository->where_in_as_models( 'id', $field_ids );
	}

	/**
	 * Get section components
	 *
	 * @return Collection<Component>
	 */
	public function get_components() {
		$component_ids = $this->get_attribute( 'components', array() );

		if ( empty( $component_ids ) ) {
			return collect();
		}

		$component_repository = spider_boxes()->get_container()->get( 'SpiderBoxes\\Database\\Repositories\\ComponentRepository' );
		return $component_repository->where_in_as_models( 'id', $component_ids );
	}

	/**
	 * Add field to section
	 *
	 * @param string|Field $field_id Field ID or Field instance.
	 * @return $this
	 */
	public function add_field( $field_id ) {
		if ( $field_id instanceof Field ) {
			$field_id = $field_id->get_attribute( 'id' );
		}

		$fields   = $this->get_attribute( 'fields', array() );
		$fields[] = $field_id;
		$this->set_attribute( 'fields', array_unique( $fields ) );

		return $this;
	}

	/**
	 * Remove field from section
	 *
	 * @param string|Field $field_id Field ID or Field instance.
	 * @return $this
	 */
	public function remove_field( $field_id ) {
		if ( $field_id instanceof Field ) {
			$field_id = $field_id->get_attribute( 'id' );
		}

		$fields = $this->get_attribute( 'fields', array() );
		$fields = array_diff( $fields, array( $field_id ) );
		$this->set_attribute( 'fields', array_values( $fields ) );

		return $this;
	}

	/**
	 * Add component to section
	 *
	 * @param string|Component $component_id Component ID or Component instance.
	 * @return $this
	 */
	public function add_component( $component_id ) {
		if ( $component_id instanceof Component ) {
			$component_id = $component_id->get_attribute( 'id' );
		}

		$components   = $this->get_attribute( 'components', array() );
		$components[] = $component_id;
		$this->set_attribute( 'components', array_unique( $components ) );

		return $this;
	}

	/**
	 * Remove component from section
	 *
	 * @param string|Component $component_id Component ID or Component instance.
	 * @return $this
	 */
	public function remove_component( $component_id ) {
		if ( $component_id instanceof Component ) {
			$component_id = $component_id->get_attribute( 'id' );
		}

		$components = $this->get_attribute( 'components', array() );
		$components = array_diff( $components, array( $component_id ) );
		$this->set_attribute( 'components', array_values( $components ) );

		return $this;
	}

	/**
	 * Register with section registry
	 *
	 * @param string $section_id Section ID to register with.
	 * @return bool
	 */
	public function register_with_registry( $section_id ) {
		$section_registry = spider_boxes()->get_container()->get( 'sectionRegistry' );
		return $section_registry->register_section( $section_id, $this->to_config() );
	}

	/**
	 * Clone section with optional overrides
	 *
	 * @param array $overrides Attribute overrides.
	 * @return static
	 */
	public function clone( array $overrides = array() ) {
		$attributes = $this->to_array();
		unset( $attributes['id'] ); // Remove ID to create new section.

		$attributes = array_merge( $attributes, $overrides );

		return static::create( $attributes );
	}

	/**
	 * Check if section has been modified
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
	 * Check if section is valid
	 *
	 * @return bool
	 */
	public function is_valid() {
		return $this->validate( $this->attributes );
	}

	/**
	 * Get custom validation rules for this section type
	 *
	 * @return array
	 */
	protected function get_custom_validation_rules() {
		$type = $this->get_attribute( 'type' );
		return apply_filters( "spider_boxes_section_validation_rules_{$type}", array(), $this );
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
