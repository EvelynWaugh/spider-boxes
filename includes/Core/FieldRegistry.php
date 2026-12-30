<?php
/**
 * Field registry.
 *
 * @package SpiderBoxes\Core
 */

declare(strict_types=1);

namespace SpiderBoxes\Core;

use Illuminate\Support\Collection;
use SpiderBoxes\Database\DatabaseManager;

class FieldRegistry {

	private Collection $field_types;

	private Collection $fields;

	public function __construct() {
		$this->field_types = new Collection();
		$this->fields      = new Collection();
		$this->register_default_field_types();
		add_action( 'init', array( $this, 'init_hooks' ) );
	}

	public function init_hooks(): void {
		do_action( 'spider_boxes_register_field_types', $this );
		do_action( 'spider_boxes_register_fields', $this );
	}

	private function register_default_field_types(): void {
		$defaults = array(
			'text'         => array( 'class_name' => 'SpiderBoxes\\Fields\\TextField', 'supports' => array( 'placeholder', 'value' ), 'category' => 'basic' ),
			'textarea'     => array( 'class_name' => 'SpiderBoxes\\Fields\\TextareaField', 'supports' => array( 'placeholder', 'rows', 'value' ), 'category' => 'basic' ),
			'number'       => array( 'class_name' => 'SpiderBoxes\\Fields\\NumberField', 'supports' => array( 'min', 'max', 'step', 'value' ), 'category' => 'basic' ),
			'wysiwyg'      => array( 'class_name' => 'SpiderBoxes\\Fields\\WysiwygField', 'supports' => array( 'value' ), 'category' => 'content' ),
			'select'       => array( 'class_name' => 'SpiderBoxes\\Fields\\SelectField', 'supports' => array( 'options', 'multiple', 'placeholder', 'value' ), 'category' => 'choice' ),
			'react-select' => array( 'class_name' => 'SpiderBoxes\\Fields\\ReactSelectField', 'supports' => array( 'options', 'multiple', 'async', 'ajax_action', 'value' ), 'category' => 'choice' ),
			'checkbox'     => array( 'class_name' => 'SpiderBoxes\\Fields\\CheckboxField', 'supports' => array( 'options', 'multiple', 'value' ), 'category' => 'choice' ),
			'radio'        => array( 'class_name' => 'SpiderBoxes\\Fields\\RadioField', 'supports' => array( 'options', 'value' ), 'category' => 'choice' ),
			'switcher'     => array( 'class_name' => 'SpiderBoxes\\Fields\\SwitcherField', 'supports' => array( 'value' ), 'category' => 'choice' ),
			'range'        => array( 'class_name' => 'SpiderBoxes\\Fields\\RangeField', 'supports' => array( 'min', 'max', 'step', 'value' ), 'category' => 'basic' ),
			'media'        => array( 'class_name' => 'SpiderBoxes\\Fields\\MediaField', 'supports' => array( 'multiple', 'mime_types', 'value' ), 'category' => 'content' ),
			'datetime'     => array( 'class_name' => 'SpiderBoxes\\Fields\\DateTimeField', 'supports' => array( 'format', 'min', 'max', 'value' ), 'category' => 'basic' ),
			'button'       => array( 'class_name' => 'SpiderBoxes\\Fields\\ButtonField', 'supports' => array( 'onclick' ), 'category' => 'basic' ),
			'repeater'     => array( 'class_name' => 'SpiderBoxes\\Fields\\RepeaterField', 'supports' => array( 'fields', 'min', 'max', 'value' ), 'category' => 'layout' ),
		);

		foreach ( $defaults as $type => $config ) {
			$this->register_field_type( $type, $config );
		}
	}

	/**
	 * @param array<string, mixed> $config Type configuration.
	 */
	public function register_field_type( string $type, array $config ): bool {
		if ( $this->field_types->has( $type ) ) {
			return false;
		}

		$this->field_types->put(
			$type,
			wp_parse_args(
				$config,
				array(
					'class_name'  => '',
					'supports'    => array(),
					'category'    => 'basic',
					'description' => '',
				)
			)
		);

		do_action( 'spider_boxes_field_type_registered', $type, $config );
		return true;
	}

	/**
	 * @param array<string, mixed> $args Field arguments.
	 */
	public function register_field( string $id, array $args ): bool {
		if ( $this->fields->has( $id ) ) {
			return false;
		}

		$args = wp_parse_args(
			$args,
			array(
				'type'        => 'text',
				'title'       => '',
				'description' => '',
				'value'       => '',
				'context'     => 'default',
			)
		);

		if ( ! $this->field_type_exists( (string) $args['type'] ) ) {
			return false;
		}

		$this->fields->put( $id, $args );
		do_action( 'spider_boxes_field_registered', $id, $args );
		return true;
	}

	public function get_field_types(): Collection {
		return apply_filters( 'spider_boxes_get_field_types', $this->field_types );
	}

	/**
	 * Combined registry + database field types.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public function get_all_field_types(): array {
		$combined = array();

		foreach ( $this->field_types as $type => $config ) {
			$combined[ $type ] = array(
				'id'          => $type,
				'type'        => $type,
				'name'        => ucwords( str_replace( array( '-', '_' ), ' ', (string) $type ) ),
				'class_name'  => $config['class_name'] ?? '',
				'description' => $config['description'] ?? '',
				'supports'    => $config['supports'] ?? array(),
				'category'    => $config['category'] ?? 'basic',
				'is_active'   => true,
				'sort_order'  => 0,
			);
		}

		try {
			foreach ( DatabaseManager::get_db_field_types() as $db_type ) {
				$key              = (string) $db_type['type'];
				$combined[ $key ] = array_merge( $combined[ $key ] ?? array(), $db_type, array( 'id' => $key, 'type' => $key ) );
			}
		} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
			// Database may not be ready during early boot.
		}

		$active = array_values(
			array_filter(
				$combined,
				static fn( array $type ): bool => (bool) ( $type['is_active'] ?? true )
			)
		);

		usort(
			$active,
			static function ( array $a, array $b ): int {
				$sort = ( $a['sort_order'] ?? 0 ) <=> ( $b['sort_order'] ?? 0 );
				return 0 !== $sort ? $sort : strcmp( (string) ( $a['name'] ?? '' ), (string) ( $b['name'] ?? '' ) );
			}
		);

		return apply_filters( 'spider_boxes_get_all_field_types', $active );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get_field_type( string $type ): ?array {
		$config = $this->field_types->get( $type );
		return is_array( $config ) ? $config : null;
	}

	/**
	 * Alias used by older renderers.
	 *
	 * @return array<string, mixed>|null
	 */
	public function get( string $type ): ?array {
		return $this->get_field_type( $type );
	}

	public function get_fields( string $parent = '' ): Collection {
		$fields = $this->fields;
		if ( '' !== $parent ) {
			$fields = $fields->filter( static fn( array $field ): bool => ( $field['parent'] ?? '' ) === $parent );
		}

		return apply_filters( 'spider_boxes_get_fields', $fields, $parent );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get_field( string $id ): ?array {
		$field = $this->fields->get( $id );
		return is_array( $field ) ? $field : null;
	}

	public function remove_field( string $id ): bool {
		if ( ! $this->fields->has( $id ) ) {
			return false;
		}

		$this->fields->forget( $id );
		do_action( 'spider_boxes_field_removed', $id );
		return true;
	}

	public function field_type_exists( string $type ): bool {
		return $this->field_types->has( $type );
	}

	public function field_exists( string $id ): bool {
		return $this->fields->has( $id );
	}
}
