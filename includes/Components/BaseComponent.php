<?php
/**
 * Base layout component.
 *
 * @package SpiderBoxes\Components
 */

declare(strict_types=1);

namespace SpiderBoxes\Components;

use SpiderBoxes\Core\ComponentFactory;
use SpiderBoxes\Core\FieldFactory;

abstract class BaseComponent {

	/**
	 * @var array<string, mixed>
	 */
	protected array $config;

	/**
	 * @param array<string, mixed> $config Component configuration.
	 */
	public function __construct(
		protected string $id,
		array $config,
		protected FieldFactory $field_factory,
		protected ComponentFactory $component_factory
	) {
		$this->config = wp_parse_args( $config, $this->get_defaults() );
	}

	/**
	 * @return array<string, mixed>
	 */
	protected function get_defaults(): array {
		return array(
			'type'        => '',
			'title'       => '',
			'description' => '',
			'class'       => '',
			'children'    => array(),
			'fields'      => array(),
		);
	}

	/**
	 * @param array<string, mixed> $values Field values keyed by slug.
	 */
	abstract public function render( array $values = array() ): string;

	public function set_config( array $config ): void {
		$this->config = wp_parse_args( $config, $this->get_defaults() );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function get_config(): array {
		return $this->config;
	}

	public function get_id(): string {
		return $this->id;
	}

	public function get_type(): string {
		return (string) $this->config['type'];
	}

	/**
	 * @param array<string, mixed> $values Field values.
	 */
	protected function render_fields( array $values ): string {
		$html   = '';
		$fields = is_array( $this->config['fields'] ?? null ) ? $this->config['fields'] : array();

		foreach ( $fields as $field_config ) {
			$field_id = (string) ( $field_config['slug'] ?? $field_config['id'] ?? '' );
			$field    = $this->field_factory->make( $field_id, $field_config );
			if ( ! $field ) {
				continue;
			}
			$html .= $field->render( $values[ $field_id ] ?? ( $field_config['value'] ?? '' ) );
		}

		return $html;
	}

	/**
	 * @param array<string, mixed> $values Field values.
	 */
	protected function render_children( array $values ): string {
		$html     = '';
		$children = is_array( $this->config['children'] ?? null ) ? $this->config['children'] : array();

		foreach ( $children as $child_config ) {
			$child_id  = (string) ( $child_config['slug'] ?? $child_config['id'] ?? '' );
			$component = $this->component_factory->make( $child_id, $child_config );
			if ( $component ) {
				$html .= $component->render( $values );
			}
		}

		return $html;
	}

	/**
	 * @param array<string, mixed> $values Submitted values.
	 * @return array<string, mixed>
	 */
	public function sanitize( array $values ): array {
		$sanitized = array();

		foreach ( (array) ( $this->config['fields'] ?? array() ) as $field_config ) {
			$field_id = (string) ( $field_config['slug'] ?? $field_config['id'] ?? '' );
			$field    = $this->field_factory->make( $field_id, $field_config );
			if ( $field && array_key_exists( $field_id, $values ) ) {
				$sanitized[ $field_id ] = $field->sanitize( $values[ $field_id ] );
			}
		}

		foreach ( (array) ( $this->config['children'] ?? array() ) as $child_config ) {
			$child_id  = (string) ( $child_config['slug'] ?? $child_config['id'] ?? '' );
			$component = $this->component_factory->make( $child_id, $child_config );
			if ( $component ) {
				$sanitized = array_merge( $sanitized, $component->sanitize( $values ) );
			}
		}

		return $sanitized;
	}
}
