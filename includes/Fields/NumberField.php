<?php
/**
 * Number field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class NumberField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type' => 'number',
				'min'  => '',
				'max'  => '',
				'step' => '1',
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value = $value ?? $this->config['value'];
		$attrs = array(
			'type'  => 'number',
			'value' => (string) $value,
			'class' => 'spider-boxes-number-field',
			'step'  => (string) $this->config['step'],
		);
		if ( '' !== (string) $this->config['min'] ) {
			$attrs['min'] = (string) $this->config['min'];
		}
		if ( '' !== (string) $this->config['max'] ) {
			$attrs['max'] = (string) $this->config['max'];
		}

		return $this->wrap_field( '<input' . $this->get_attributes( $attrs ) . ' />' );
	}

	public function sanitize( mixed $value ): int|float|string {
		if ( '' === $value || null === $value ) {
			return '';
		}

		return is_numeric( $value ) ? $value + 0 : '';
	}

	public function validate( mixed $value ): bool|\WP_Error {
		$parent = parent::validate( $value );
		if ( true !== $parent ) {
			return $parent;
		}
		if ( '' === $value || null === $value ) {
			return true;
		}
		if ( ! is_numeric( $value ) ) {
			return new \WP_Error( 'invalid_number', __( 'Value must be a number.', 'spider-boxes' ) );
		}

		return true;
	}
}
