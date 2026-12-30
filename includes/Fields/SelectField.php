<?php
/**
 * Select field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class SelectField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'        => 'select',
				'options'     => array(),
				'multiple'    => false,
				'placeholder' => '',
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value    = $value ?? $this->config['value'];
		$options  = $this->normalize_options( $this->config['options'] );
		$multiple = (bool) $this->config['multiple'];
		if ( $multiple && ! is_array( $value ) ) {
			$value = '' !== (string) $value ? array( $value ) : array();
		}

		$attrs = array(
			'class' => 'spider-boxes-select-field',
			'name'  => $this->input_name( $multiple ),
		);
		if ( $multiple ) {
			$attrs['multiple'] = true;
		}

		$content = '<select' . $this->get_attributes( $attrs ) . '>';
		if ( ! $multiple && ! empty( $this->config['placeholder'] ) ) {
			$content .= '<option value="">' . esc_html( (string) $this->config['placeholder'] ) . '</option>';
		}

		foreach ( $options as $option_value => $option_label ) {
			$selected = $multiple ? in_array( (string) $option_value, array_map( 'strval', (array) $value ), true ) : (string) $value === (string) $option_value;
			$content .= '<option value="' . esc_attr( (string) $option_value ) . '"' . selected( $selected, true, false ) . '>' . esc_html( $option_label ) . '</option>';
		}
		$content .= '</select>';

		return $this->wrap_field( $content );
	}

	public function sanitize( mixed $value ): mixed {
		$options = array_keys( $this->normalize_options( $this->config['options'] ) );
		if ( $this->config['multiple'] ) {
			if ( ! is_array( $value ) ) {
				return array();
			}
			return array_values( array_filter( $value, static fn( mixed $val ): bool => in_array( (string) $val, $options, true ) ) );
		}

		return in_array( (string) $value, $options, true ) ? (string) $value : '';
	}
}
