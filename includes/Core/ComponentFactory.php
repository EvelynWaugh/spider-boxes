<?php
/**
 * Component factory.
 *
 * @package SpiderBoxes\Core
 */

declare(strict_types=1);

namespace SpiderBoxes\Core;

use SpiderBoxes\Components\BaseComponent;
use SpiderBoxes\Database\DatabaseManager;

class ComponentFactory {

	public function __construct(
		private ComponentRegistry $component_registry,
		private FieldFactory $field_factory
	) {}

	/**
	 * @param array<string, mixed> $config Component configuration.
	 */
	public function make( string $id, array $config ): ?BaseComponent {
		$type  = (string) ( $config['type'] ?? '' );
		$entry = $this->component_registry->get_component_type( $type );
		$class = is_array( $entry ) ? (string) ( $entry['class_name'] ?? '' ) : '';

		if ( '' === $class || ! class_exists( $class ) ) {
			return null;
		}

		$component = new $class( $id, $config, $this->field_factory, $this );
		return $component instanceof BaseComponent ? $component : null;
	}

	/**
	 * Persist a layout component and its default children.
	 *
	 * @param array<string, mixed> $args Component arguments.
	 * @return array<string, mixed>
	 */
	public function create_with_defaults( string $type, int $section_id, array $args = array() ): array {
		$repo  = DatabaseManager::get_repository( 'component' );
		$title = (string) ( $args['title'] ?? ucfirst( $type ) );
		$slug  = DatabaseManager::unique_slug( 'component', (string) ( $args['slug'] ?? $title ) );

		$id = $repo->create(
			array(
				'slug'        => $slug,
				'type'        => $type,
				'title'       => $title,
				'description' => (string) ( $args['description'] ?? '' ),
				'context'     => (string) ( $args['context'] ?? 'default' ),
				'section_id'  => $section_id,
				'parent_id'   => (int) ( $args['parent_id'] ?? 0 ),
				'sort_order'  => (int) ( $args['sort_order'] ?? 0 ),
				'settings'    => $args['settings'] ?? array(),
				'is_active'   => 1,
			)
		);

		$created = $repo->find( (int) $id ) ?? array();

		foreach ( $this->default_children( $type ) as $index => $child ) {
			$this->create_with_defaults(
				$child['type'],
				$section_id,
				array(
					'title'      => $child['title'],
					'parent_id'  => (int) $id,
					'sort_order' => $index,
					'settings'   => $child['settings'],
				)
			);
		}

		return $created;
	}

	/**
	 * @return array<int, array{type: string, title: string, settings: array<string, mixed>}>
	 */
	private function default_children( string $type ): array {
		return match ( $type ) {
			'row'       => array(
				array( 'type' => 'column', 'title' => __( 'Column 1', 'spider-boxes' ), 'settings' => array( 'width' => '6/12' ) ),
				array( 'type' => 'column', 'title' => __( 'Column 2', 'spider-boxes' ), 'settings' => array( 'width' => '6/12' ) ),
			),
			'accordion' => array(
				array( 'type' => 'pane', 'title' => __( 'Pane 1', 'spider-boxes' ), 'settings' => array( 'collapsed' => false ) ),
			),
			'tabs'      => array(
				array( 'type' => 'tab', 'title' => __( 'Tab 1', 'spider-boxes' ), 'settings' => array( 'active' => true ) ),
			),
			default     => array(),
		};
	}
}
