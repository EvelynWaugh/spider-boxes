<?php
/**
 * Range field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class RangeField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type' => 'range',
				'min'  => 0,
				'max'  => 100,
				'step' => 1,
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value = $value ?? $this->config['value'];
		$min   = (float) $this->config['min'];
		$max   = (float) $this->config['max'];
		$value = max( $min, min( $max, (float) $value ) );

		$content  = '<div class="spider-boxes-range-container">';
		$content .= '<input' . $this->get_attributes(
			array(
				'type'  => 'range',
				'value' => (string) $value,
				'min'   => (string) $min,
				'max'   => (string) $max,
				'step'  => (string) $this->config['step'],
				'class' => 'spider-boxes-range-field',
			)
		) . ' />';
		$content .= '<span class="spider-boxes-range-current">' . esc_html( (string) $value ) . '</span>';
		$content .= '</div>';

		return $this->wrap_field( $content );
	}

	public function sanitize( mixed $value ): float {
		$min   = (float) $this->config['min'];
		$max   = (float) $this->config['max'];
		$step  = (float) $this->config['step'];
		$value = max( $min, min( $max, (float) $value ) );
		if ( $step > 0 ) {
			$value = round( $value / $step ) * $step;
		}

		return $value;
	}
}
