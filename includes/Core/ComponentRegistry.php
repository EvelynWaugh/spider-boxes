<?php
/**
 * Component registry.
 *
 * @package SpiderBoxes\Core
 */

declare(strict_types=1);

namespace SpiderBoxes\Core;

use Illuminate\Support\Collection;
use SpiderBoxes\Database\DatabaseManager;

class ComponentRegistry {

	private Collection $component_types;

	private Collection $components;

	public function __construct() {
		$this->component_types = new Collection();
		$this->components      = new Collection();
		$this->register_default_component_types();
		add_action( 'init', array( $this, 'init_hooks' ) );
	}

	public function init_hooks(): void {
		do_action( 'spider_boxes_register_component_types', $this );
		do_action( 'spider_boxes_register_components', $this );
	}

	private function register_default_component_types(): void {
		$defaults = array(
			'accordion' => array(
				'class_name' => 'SpiderBoxes\\Components\\AccordionComponent',
				'supports'   => array( 'title', 'description' ),
				'children'   => array( 'pane' ),
				'category'   => 'layout',
			),
			'pane'      => array(
				'class_name' => 'SpiderBoxes\\Components\\PaneComponent',
				'supports'   => array( 'title', 'description', 'collapsed' ),
				'parent'     => 'accordion',
				'category'   => 'layout',
			),
			'tabs'      => array(
				'class_name' => 'SpiderBoxes\\Components\\TabsComponent',
				'supports'   => array( 'title' ),
				'children'   => array( 'tab' ),
				'category'   => 'layout',
			),
			'tab'       => array(
				'class_name' => 'SpiderBoxes\\Components\\TabComponent',
				'supports'   => array( 'title', 'icon', 'active' ),
				'parent'     => 'tabs',
				'category'   => 'layout',
			),
			'row'       => array(
				'class_name' => 'SpiderBoxes\\Components\\RowComponent',
				'supports'   => array( 'title', 'gap', 'align' ),
				'children'   => array( 'column' ),
				'category'   => 'layout',
			),
			'column'    => array(
				'class_name' => 'SpiderBoxes\\Components\\ColumnComponent',
				'supports'   => array( 'width', 'align' ),
				'parent'     => 'row',
				'category'   => 'layout',
			),
		);

		foreach ( $defaults as $type => $config ) {
			$this->register_component_type( $type, $config );
		}
	}

	/**
	 * @param array<string, mixed> $config Type configuration.
	 */
	public function register_component_type( string $type, array $config ): bool {
		if ( $this->component_types->has( $type ) ) {
			return false;
		}

		$this->component_types->put(
			$type,
			wp_parse_args(
				$config,
				array(
					'class_name' => '',
					'supports'   => array(),
					'children'   => array(),
					'parent'     => '',
					'category'   => 'layout',
				)
			)
		);

		do_action( 'spider_boxes_component_type_registered', $type, $config );
		return true;
	}

	/**
	 * @param array<string, mixed> $args Component arguments.
	 */
	public function register_component( string $id, array $args ): bool {
		if ( $this->components->has( $id ) ) {
			return false;
		}

		$args = wp_parse_args(
			$args,
			array(
				'type'    => 'row',
				'title'   => '',
				'context' => 'default',
			)
		);

		if ( ! $this->component_type_exists( (string) $args['type'] ) ) {
			return false;
		}

		$this->components->put( $id, $args );
		do_action( 'spider_boxes_component_registered', $id, $args );
		return true;
	}

	public function get_component_types(): Collection {
		return apply_filters( 'spider_boxes_get_component_types', $this->component_types );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function get_all_component_types(): array {
		$combined = array();

		foreach ( $this->component_types as $type => $config ) {
			$combined[ $type ] = array_merge(
				$config,
				array(
					'id'        => $type,
					'type'      => $type,
					'name'      => ucwords( str_replace( array( '-', '_' ), ' ', (string) $type ) ),
					'is_active' => true,
				)
			);
		}

		try {
			$rows = DatabaseManager::get_repository( 'component_type' )->all( array( 'is_active' => 1 ) );
			foreach ( $rows as $db_type ) {
				$key              = (string) $db_type['type'];
				$combined[ $key ] = array_merge( $combined[ $key ] ?? array(), $db_type, array( 'id' => $key, 'type' => $key ) );
			}
		} catch ( \Throwable $e ) { // phpcs:ignore Generic.CodeAnalysis.EmptyStatement.DetectedCatch
		}

		return array_values( $combined );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get_component_type( string $type ): ?array {
		$config = $this->component_types->get( $type );
		return is_array( $config ) ? $config : null;
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get( string $type ): ?array {
		return $this->get_component_type( $type );
	}

	public function get_components( string $parent = '' ): Collection {
		$components = $this->components;
		if ( '' !== $parent ) {
			$components = $components->filter( static fn( array $component ): bool => (string) ( $component['parent'] ?? '' ) === $parent );
		}

		return apply_filters( 'spider_boxes_get_components', $components, $parent );
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public function get_component( string $id ): ?array {
		$component = $this->components->get( $id );
		return is_array( $component ) ? $component : null;
	}

	public function component_type_exists( string $type ): bool {
		return $this->component_types->has( $type );
	}

	public function component_exists( string $id ): bool {
		return $this->components->has( $id );
	}

	/**
	 * @return array<int, string>
	 */
	public function get_allowed_children( string $type ): array {
		$config = $this->get_component_type( $type );
		return is_array( $config ) ? (array) ( $config['children'] ?? array() ) : array();
	}

	public function get_parent_type( string $type ): ?string {
		$config = $this->get_component_type( $type );
		$parent = is_array( $config ) ? (string) ( $config['parent'] ?? '' ) : '';
		return '' !== $parent ? $parent : null;
	}

	public function is_leaf( string $type ): bool {
		return in_array( $type, array( 'column', 'pane', 'tab' ), true );
	}
}
