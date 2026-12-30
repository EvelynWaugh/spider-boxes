<?php
/**
 * Base section renderer.
 *
 * @package SpiderBoxes\Sections
 */

declare(strict_types=1);

namespace SpiderBoxes\Sections;

use SpiderBoxes\Core\ComponentFactory;
use SpiderBoxes\Core\FieldFactory;

abstract class BaseSection {

	/**
	 * @param array<string, mixed> $config Section tree config.
	 */
	public function __construct(
		protected array $config,
		protected FieldFactory $field_factory,
		protected ComponentFactory $component_factory
	) {}

	/**
	 * @param array<string, mixed> $values Field values.
	 */
	abstract public function render( array $values = array() ): string;

	/**
	 * @param array<string, mixed> $values Field values.
	 */
	protected function render_tree( array $values ): string {
		$html = '';

		foreach ( (array) ( $this->config['fields'] ?? array() ) as $field_config ) {
			$field_id = (string) ( $field_config['slug'] ?? $field_config['id'] ?? '' );
			$field    = $this->field_factory->make( $field_id, $field_config );
			if ( $field ) {
				$html .= $field->render( $values[ $field_id ] ?? ( $field_config['value'] ?? '' ) );
			}
		}

		foreach ( (array) ( $this->config['components'] ?? array() ) as $component_config ) {
			$component_id = (string) ( $component_config['slug'] ?? $component_config['id'] ?? '' );
			$component    = $this->component_factory->make( $component_id, $component_config );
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

		foreach ( (array) ( $this->config['components'] ?? array() ) as $component_config ) {
			$component_id = (string) ( $component_config['slug'] ?? $component_config['id'] ?? '' );
			$component    = $this->component_factory->make( $component_id, $component_config );
			if ( $component ) {
				$sanitized = array_merge( $sanitized, $component->sanitize( $values ) );
			}
		}

		return $sanitized;
	}
}
