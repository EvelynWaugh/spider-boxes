<?php
/**
 * Textarea field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class TextareaField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'        => 'textarea',
				'placeholder' => '',
				'rows'        => 4,
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value = $value ?? $this->config['value'];
		$attrs = array(
			'class' => 'spider-boxes-textarea-field',
			'rows'  => (int) $this->config['rows'],
		);
		if ( ! empty( $this->config['placeholder'] ) ) {
			$attrs['placeholder'] = $this->config['placeholder'];
		}

		return $this->wrap_field( '<textarea' . $this->get_attributes( $attrs ) . '>' . esc_textarea( (string) $value ) . '</textarea>' );
	}

	public function sanitize( mixed $value ): string {
		return sanitize_textarea_field( (string) $value );
	}
}
