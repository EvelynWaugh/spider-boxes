<?php
/**
 * Checkbox field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class CheckboxField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'     => 'checkbox',
				'options'  => array(),
				'multiple' => false,
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value   = $value ?? $this->config['value'];
		$options = $this->normalize_options( $this->config['options'] );

		if ( array() === $options ) {
			$checked = ! empty( $value ) && '0' !== (string) $value;
			$content = '<label class="spider-boxes-checkbox-label"><input' . $this->get_attributes(
				array(
					'type'    => 'checkbox',
					'value'   => '1',
					'checked' => $checked,
					'class'   => 'spider-boxes-checkbox-option',
				)
			) . ' /> <span>' . esc_html( (string) ( $this->config['label'] ?: $this->config['title'] ) ) . '</span></label>';
			return $this->wrap_field( $content );
		}

		$multiple = (bool) $this->config['multiple'] || count( $options ) > 1;
		if ( $multiple && ! is_array( $value ) ) {
			$value = '' !== (string) $value ? array( $value ) : array();
		}

		$content = '<div class="spider-boxes-checkbox-group">';
		foreach ( $options as $option_value => $option_label ) {
			$option_id = $this->id . '_' . $option_value;
			$checked   = $multiple ? in_array( (string) $option_value, array_map( 'strval', (array) $value ), true ) : (string) $value === (string) $option_value;
			$content  .= '<label class="spider-boxes-checkbox-label" for="' . esc_attr( $option_id ) . '">';
			$content  .= '<input' . $this->get_attributes(
				array(
					'type'    => 'checkbox',
					'id'      => $option_id,
					'name'    => $this->input_name( $multiple ),
					'value'   => $option_value,
					'checked' => $checked,
					'class'   => 'spider-boxes-checkbox-option',
				)
			) . ' />';
			$content  .= '<span class="spider-boxes-checkbox-text">' . esc_html( $option_label ) . '</span></label>';
		}
		$content .= '</div>';

		return $this->wrap_field( $content );
	}

	public function sanitize( mixed $value ): mixed {
		$options = array_keys( $this->normalize_options( $this->config['options'] ) );
		if ( array() === $options ) {
			return ! empty( $value ) ? '1' : '0';
		}
		if ( $this->config['multiple'] || is_array( $value ) ) {
			if ( ! is_array( $value ) ) {
				return array();
			}
			return array_values( array_filter( $value, static fn( mixed $val ): bool => in_array( (string) $val, $options, true ) ) );
		}

		return in_array( (string) $value, $options, true ) ? (string) $value : '';
	}
}
