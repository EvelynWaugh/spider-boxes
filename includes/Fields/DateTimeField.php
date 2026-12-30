<?php
/**
 * Datetime field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class DateTimeField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'   => 'datetime',
				'format' => 'Y-m-d\TH:i',
				'min'    => '',
				'max'    => '',
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value = $value ?? $this->config['value'];
		if ( ! empty( $value ) ) {
			$timestamp = is_numeric( $value ) ? (int) $value : strtotime( (string) $value );
			if ( $timestamp ) {
				$value = date( 'Y-m-d\TH:i', $timestamp );
			}
		}

		$attrs = array(
			'type'  => 'datetime-local',
			'value' => (string) $value,
			'class' => 'spider-boxes-datetime-field',
		);

		return $this->wrap_field( '<input' . $this->get_attributes( $attrs ) . ' />' );
	}

	public function sanitize( mixed $value ): string {
		if ( empty( $value ) ) {
			return '';
		}
		$timestamp = is_numeric( $value ) ? (int) $value : strtotime( (string) $value );
		return $timestamp ? date( (string) $this->config['format'], $timestamp ) : '';
	}
}
