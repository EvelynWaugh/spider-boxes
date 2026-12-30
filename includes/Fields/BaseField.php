<?php
/**
 * Base field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

use SpiderBoxes\Core\FieldRegistry;

abstract class BaseField {

	/**
	 * @var array<string, mixed>
	 */
	protected array $config;

	public function __construct(
		protected string $id,
		array $config,
		protected ?FieldRegistry $field_registry = null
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
			'value'       => '',
			'class'       => '',
			'label'       => '',
			'show_tip'    => true,
			'required'    => false,
			'validation'  => array(),
			'condition'   => array(),
			'context'     => 'default',
		);
	}

	abstract public function render( mixed $value = null ): string;

	public function sanitize( mixed $value ): mixed {
		return $value;
	}

	public function validate( mixed $value ): bool|\WP_Error {
		if ( ! empty( $this->config['required'] ) && ( null === $value || '' === $value || array() === $value ) ) {
			return new \WP_Error( 'required', sprintf( __( '%s is required.', 'spider-boxes' ), $this->config['title'] ?: $this->id ) );
		}

		return true;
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

	public function set_config( array $config ): void {
		$this->config = wp_parse_args( $config, $this->get_defaults() );
	}

	public function supports( string $feature ): bool {
		$registry = $this->field_registry ?? spider_boxes()->get( FieldRegistry::class );
		$type     = $registry->get_field_type( $this->get_type() );
		return is_array( $type ) && in_array( $feature, $type['supports'] ?? array(), true );
	}

	protected function input_name( bool $multiple = false ): string {
		$name = 'spider_boxes[' . $this->id . ']';
		return $multiple ? $name . '[]' : $name;
	}

	protected function wrap_field( string $content ): string {
		$wrapper_class = 'spider-boxes-field spider-boxes-field-' . $this->get_type();
		if ( ! empty( $this->config['class'] ) ) {
			$wrapper_class .= ' ' . $this->config['class'];
		}

		$output  = '<div class="' . esc_attr( $wrapper_class ) . '" data-field-id="' . esc_attr( $this->id ) . '" data-spider-boxes-field="1" data-field-type="' . esc_attr( $this->get_type() ) . '">';
		$label   = (string) ( $this->config['label'] ?: $this->config['title'] );
		if ( '' !== $label && 'button' !== $this->get_type() ) {
			$output .= '<label class="spider-boxes-field-label" for="' . esc_attr( $this->id ) . '">' . esc_html( $label );
			if ( ! empty( $this->config['required'] ) ) {
				$output .= ' <span class="spider-boxes-required">*</span>';
			}
			$output .= '</label>';
		}
		$output .= '<div class="spider-boxes-field-content">' . $content . '</div>';
		if ( ! empty( $this->config['description'] ) && ! empty( $this->config['show_tip'] ) ) {
			$output .= '<p class="spider-boxes-field-description">' . esc_html( (string) $this->config['description'] ) . '</p>';
		}
		$output .= '</div>';

		return $output;
	}

	/**
	 * @param array<string, mixed> $additional_attrs Extra attributes.
	 */
	protected function get_attributes( array $additional_attrs = array() ): string {
		$attrs = array_merge(
			array(
				'id'              => $this->id,
				'name'            => $this->input_name(),
				'data-field-type' => $this->get_type(),
			),
			$additional_attrs
		);

		$attr_string = '';
		foreach ( $attrs as $key => $value ) {
			if ( is_bool( $value ) ) {
				if ( $value ) {
					$attr_string .= ' ' . esc_attr( (string) $key );
				}
			} else {
				$attr_string .= ' ' . esc_attr( (string) $key ) . '="' . esc_attr( (string) $value ) . '"';
			}
		}

		return $attr_string;
	}

	/**
	 * @return array<string, string>
	 */
	protected function normalize_options( mixed $options ): array {
		if ( ! is_array( $options ) ) {
			return array();
		}

		$normalized = array();
		foreach ( $options as $key => $option ) {
			if ( is_array( $option ) ) {
				$normalized[ (string) ( $option['value'] ?? $key ) ] = (string) ( $option['label'] ?? $option['value'] ?? $key );
			} else {
				$normalized[ (string) $key ] = (string) $option;
			}
		}

		return $normalized;
	}
}
