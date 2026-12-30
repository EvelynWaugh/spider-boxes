<?php
/**
 * Radio field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class RadioField extends BaseField {

	protected function get_defaults(): array {
		return array_merge( parent::get_defaults(), array( 'type' => 'radio', 'options' => array() ) );
	}

	public function render( mixed $value = null ): string {
		$value   = $value ?? $this->config['value'];
		$options = $this->normalize_options( $this->config['options'] );
		if ( array() === $options ) {
			return $this->wrap_field( '<p>' . esc_html__( 'No options available', 'spider-boxes' ) . '</p>' );
		}

		$content = '<div class="spider-boxes-radio-group">';
		foreach ( $options as $option_value => $option_label ) {
			$option_id = $this->id . '_' . $option_value;
			$content  .= '<label class="spider-boxes-radio-label" for="' . esc_attr( $option_id ) . '">';
			$content  .= '<input' . $this->get_attributes(
				array(
					'type'    => 'radio',
					'id'      => $option_id,
					'value'   => $option_value,
					'checked' => (string) $value === (string) $option_value,
					'class'   => 'spider-boxes-radio-option',
				)
			) . ' />';
			$content  .= '<span class="spider-boxes-radio-text">' . esc_html( $option_label ) . '</span></label>';
		}
		$content .= '</div>';

		return $this->wrap_field( $content );
	}

	public function sanitize( mixed $value ): string {
		$options = array_keys( $this->normalize_options( $this->config['options'] ) );
		return in_array( (string) $value, $options, true ) ? (string) $value : '';
	}
}
