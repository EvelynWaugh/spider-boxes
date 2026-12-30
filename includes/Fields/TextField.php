<?php
/**
 * Text field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class TextField extends BaseField {

	protected function get_defaults(): array {
		return array_merge( parent::get_defaults(), array( 'type' => 'text', 'placeholder' => '' ) );
	}

	public function render( mixed $value = null ): string {
		$value = $value ?? $this->config['value'];
		$attrs = array(
			'type'  => 'text',
			'value' => (string) $value,
			'class' => 'spider-boxes-text-field',
		);
		if ( ! empty( $this->config['placeholder'] ) ) {
			$attrs['placeholder'] = $this->config['placeholder'];
		}

		return $this->wrap_field( '<input' . $this->get_attributes( $attrs ) . ' />' );
	}

	public function sanitize( mixed $value ): string {
		return sanitize_text_field( (string) $value );
	}
}
