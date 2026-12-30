<?php
/**
 * Section tree persistence and validation.
 *
 * @package SpiderBoxes\Core
 */

declare(strict_types=1);

namespace SpiderBoxes\Core;

use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Models\Component;
use SpiderBoxes\Database\Models\Field;
use SpiderBoxes\Database\Repositories\ComponentRepository;
use SpiderBoxes\Database\Repositories\FieldRepository;
use SpiderBoxes\Database\Repositories\SectionRepository;

class TreeService {

	public function __construct( private ComponentRegistry $component_registry ) {}

	/**
	 * @return array<string, mixed>|\WP_Error
	 */
	public function get_tree( int|string $section_id ): array|\WP_Error {
		$section_repo = DatabaseManager::get_repository( 'section' );
		assert( $section_repo instanceof SectionRepository );
		$section = $section_repo->find_by_id_or_slug( $section_id );

		if ( ! $section ) {
			return new \WP_Error( 'section_not_found', __( 'Section not found.', 'spider-boxes' ), array( 'status' => 404 ) );
		}

		return $this->build_tree( $section );
	}

	/**
	 * @param array<string, mixed> $section Section row.
	 * @return array<string, mixed>
	 */
	public function build_tree( array $section ): array {
		$section_id     = (int) $section['id'];
		$component_repo = DatabaseManager::get_repository( 'component' );
		$field_repo     = DatabaseManager::get_repository( 'field' );
		assert( $component_repo instanceof ComponentRepository );
		assert( $field_repo instanceof FieldRepository );

		$components = $component_repo->for_section( $section_id );
		$fields     = $field_repo->all( array( '_order_by' => 'sort_order' ) );

		$section_fields = $fields->filter(
			static fn( array $field ): bool => 'section' === ( $field['parent_type'] ?? '' ) && (int) ( $field['parent_id'] ?? 0 ) === $section_id
		)->values();

		$nodes = array();
		foreach ( $section_fields as $field ) {
			$nodes[] = $this->field_node( $field );
		}

		$top_components = $components->filter( static fn( array $component ): bool => 0 === (int) ( $component['parent_id'] ?? 0 ) )->values();
		foreach ( $top_components as $component ) {
			$nodes[] = $this->component_node( $component, $components->all(), $fields->all() );
		}

		usort( $nodes, static fn( array $a, array $b ): int => ( $a['sort_order'] ?? 0 ) <=> ( $b['sort_order'] ?? 0 ) );

		$direct_fields = array_values( array_filter( $nodes, static fn( array $node ): bool => 'field' === $node['kind'] ) );
		$layout        = array_values( array_filter( $nodes, static fn( array $node ): bool => 'component' === $node['kind'] ) );

		return array_merge(
			$section,
			array(
				'fields'     => $direct_fields,
				'components' => $layout,
				'nodes'      => $nodes,
			)
		);
	}

	/**
	 * Replace a section tree from builder payload.
	 *
	 * @param array<string, mixed> $payload Tree payload.
	 * @return array<string, mixed>|\WP_Error
	 */
	public function save_tree( int|string $section_id, array $payload ): array|\WP_Error {
		$section_repo = DatabaseManager::get_repository( 'section' );
		assert( $section_repo instanceof SectionRepository );
		$section = $section_repo->find_by_id_or_slug( $section_id );
		if ( ! $section ) {
			return new \WP_Error( 'section_not_found', __( 'Section not found.', 'spider-boxes' ), array( 'status' => 404 ) );
		}

		$nodes = $payload['nodes'] ?? null;
		if ( ! is_array( $nodes ) ) {
			$nodes = array_merge( (array) ( $payload['fields'] ?? array() ), (array) ( $payload['components'] ?? array() ) );
		}

		$validation = $this->validate_nodes( $nodes, 'section' );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		$sid            = (int) $section['id'];
		$component_repo = DatabaseManager::get_repository( 'component' );
		$field_repo     = DatabaseManager::get_repository( 'field' );
		assert( $component_repo instanceof ComponentRepository );
		assert( $field_repo instanceof FieldRepository );

		$existing_ids = $component_repo->for_section( $sid )->pluck( 'id' )->map( static fn( mixed $id ): int => (int) $id )->all();
		$field_repo->delete_for_section_tree( $sid, $existing_ids );
		$component_repo->delete_for_section( $sid );

		$this->persist_nodes( $nodes, $sid, 'section', $sid, 0 );

		return $this->get_tree( $sid );
	}

	/**
	 * Collect every field config from a tree for save/render.
	 *
	 * @param array<string, mixed> $tree Section tree.
	 * @return array<int, array<string, mixed>>
	 */
	public function collect_fields( array $tree ): array {
		$fields = array();
		foreach ( (array) ( $tree['fields'] ?? array() ) as $field ) {
			$fields[] = $field;
		}
		foreach ( (array) ( $tree['components'] ?? array() ) as $component ) {
			$fields = array_merge( $fields, $this->collect_component_fields( $component ) );
		}

		return $fields;
	}

	/**
	 * @param array<string, mixed> $component Component node.
	 * @return array<int, array<string, mixed>>
	 */
	private function collect_component_fields( array $component ): array {
		$fields = array();
		foreach ( (array) ( $component['fields'] ?? array() ) as $field ) {
			$fields[] = $field;
		}
		foreach ( (array) ( $component['children'] ?? array() ) as $child ) {
			$fields = array_merge( $fields, $this->collect_component_fields( $child ) );
		}

		return $fields;
	}

	/**
	 * @param array<int, array<string, mixed>> $nodes Nodes.
	 */
	private function validate_nodes( array $nodes, string $parent_kind, string $parent_type = '' ): true|\WP_Error {
		foreach ( $nodes as $node ) {
			$kind = (string) ( $node['kind'] ?? ( isset( $node['type'] ) && $this->component_registry->component_type_exists( (string) $node['type'] ) ? 'component' : 'field' ) );
			$type = (string) ( $node['type'] ?? '' );

			if ( 'field' === $kind ) {
				if ( 'component' === $parent_kind && ! $this->component_registry->is_leaf( $parent_type ) && 'section' !== $parent_kind ) {
					return new \WP_Error( 'invalid_nesting', __( 'Fields can only be placed on a section, column, pane, or tab.', 'spider-boxes' ), array( 'status' => 400 ) );
				}
				if ( 'section' !== $parent_kind && ! $this->component_registry->is_leaf( $parent_type ) ) {
					return new \WP_Error( 'invalid_nesting', __( 'Fields can only be placed on a section, column, pane, or tab.', 'spider-boxes' ), array( 'status' => 400 ) );
				}
				continue;
			}

			if ( 'section' === $parent_kind && $this->component_registry->get_parent_type( $type ) ) {
				return new \WP_Error( 'invalid_nesting', __( 'Child layout components cannot sit directly on a section.', 'spider-boxes' ), array( 'status' => 400 ) );
			}

			if ( 'component' === $parent_kind ) {
				$allowed = $this->component_registry->get_allowed_children( $parent_type );
				if ( ! in_array( $type, $allowed, true ) ) {
					return new \WP_Error( 'invalid_nesting', sprintf( __( '%1$s cannot be nested in %2$s.', 'spider-boxes' ), $type, $parent_type ), array( 'status' => 400 ) );
				}
			}

			$children = array_merge( (array) ( $node['children'] ?? array() ), (array) ( $node['fields'] ?? array() ) );
			$child_validation = $this->validate_nodes( $children, 'component', $type );
			if ( is_wp_error( $child_validation ) ) {
				return $child_validation;
			}
		}

		return true;
	}

	/**
	 * @param array<int, array<string, mixed>> $nodes Nodes to persist.
	 */
	private function persist_nodes( array $nodes, int $section_id, string $parent_type, int $parent_id, int $component_parent_id ): void {
		$field_repo     = DatabaseManager::get_repository( 'field' );
		$component_repo = DatabaseManager::get_repository( 'component' );

		foreach ( array_values( $nodes ) as $index => $node ) {
			$kind = (string) ( $node['kind'] ?? ( isset( $node['type'] ) && $this->component_registry->component_type_exists( (string) $node['type'] ) ? 'component' : 'field' ) );

			if ( 'field' === $kind ) {
				$slug = DatabaseManager::unique_slug( 'field', (string) ( $node['slug'] ?? $node['name'] ?? $node['title'] ?? 'field' ) );
				$field_repo->create(
					array(
						'slug'        => $slug,
						'type'        => (string) ( $node['type'] ?? 'text' ),
						'name'        => $slug,
						'title'       => (string) ( $node['title'] ?? $slug ),
						'description' => (string) ( $node['description'] ?? '' ),
						'context'     => (string) ( $node['context'] ?? 'default' ),
						'parent_type' => $parent_type,
						'parent_id'   => $parent_id,
						'sort_order'  => (int) ( $node['sort_order'] ?? $index ),
						'value'       => $node['value'] ?? '',
						'settings'    => $this->extract_settings( $node ),
						'is_active'   => 1,
					)
				);
				continue;
			}

			$slug = DatabaseManager::unique_slug( 'component', (string) ( $node['slug'] ?? $node['title'] ?? $node['type'] ?? 'component' ) );
			$component_id = $component_repo->create(
				array(
					'slug'        => $slug,
					'type'        => (string) ( $node['type'] ?? 'row' ),
					'title'       => (string) ( $node['title'] ?? $slug ),
					'description' => (string) ( $node['description'] ?? '' ),
					'context'     => (string) ( $node['context'] ?? 'default' ),
					'section_id'  => $section_id,
					'parent_id'   => $component_parent_id,
					'sort_order'  => (int) ( $node['sort_order'] ?? $index ),
					'settings'    => $this->extract_settings( $node ),
					'is_active'   => 1,
				)
			);

			$children = array_merge( (array) ( $node['children'] ?? array() ), (array) ( $node['fields'] ?? array() ) );
			$this->persist_nodes( $children, $section_id, 'component', (int) $component_id, (int) $component_id );
		}
	}

	/**
	 * @param array<string, mixed> $field Field row.
	 * @return array<string, mixed>
	 */
	private function field_node( array $field ): array {
		$model  = Field::from_database( $field );
		$config = $model->to_config();

		return array_merge(
			$field,
			$config,
			array(
				'kind'       => 'field',
				'id'         => (int) $field['id'],
				'slug'       => (string) $field['slug'],
				'sort_order' => (int) ( $field['sort_order'] ?? 0 ),
			)
		);
	}

	/**
	 * @param array<string, mixed>             $component Component row.
	 * @param array<int, array<string, mixed>> $components All section components.
	 * @param array<int, array<string, mixed>> $fields All fields.
	 * @return array<string, mixed>
	 */
	private function component_node( array $component, array $components, array $fields ): array {
		$model    = Component::from_database( $component );
		$children = array();

		foreach ( $components as $child ) {
			if ( (int) ( $child['parent_id'] ?? 0 ) === (int) $component['id'] ) {
				$children[] = $this->component_node( $child, $components, $fields );
			}
		}

		$child_fields = array();
		foreach ( $fields as $field ) {
			if ( 'component' === ( $field['parent_type'] ?? '' ) && (int) ( $field['parent_id'] ?? 0 ) === (int) $component['id'] ) {
				$child_fields[] = $this->field_node( $field );
			}
		}

		usort( $children, static fn( array $a, array $b ): int => ( $a['sort_order'] ?? 0 ) <=> ( $b['sort_order'] ?? 0 ) );
		usort( $child_fields, static fn( array $a, array $b ): int => ( $a['sort_order'] ?? 0 ) <=> ( $b['sort_order'] ?? 0 ) );

		return array_merge(
			$component,
			$model->to_config(),
			array(
				'kind'       => 'component',
				'id'         => (int) $component['id'],
				'slug'       => (string) $component['slug'],
				'sort_order' => (int) ( $component['sort_order'] ?? 0 ),
				'children'   => $children,
				'fields'     => $child_fields,
			)
		);
	}

	/**
	 * @param array<string, mixed> $node Node payload.
	 * @return array<string, mixed>
	 */
	private function extract_settings( array $node ): array {
		if ( isset( $node['settings'] ) && is_array( $node['settings'] ) ) {
			$settings = $node['settings'];
		} else {
			$settings = array();
		}

		foreach ( array( 'placeholder', 'options', 'multiple', 'required', 'min', 'max', 'step', 'rows', 'width', 'gap', 'align', 'collapsed', 'active', 'mime_types', 'fields' ) as $key ) {
			if ( array_key_exists( $key, $node ) ) {
				$settings[ $key ] = $node[ $key ];
			}
		}

		return $settings;
	}
}
