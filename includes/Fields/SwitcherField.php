<?php
/**
 * Switcher field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class SwitcherField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'      => 'switcher',
				'on_value'  => '1',
				'off_value' => '0',
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value  = $value ?? $this->config['value'];
		$is_on  = (string) $value === (string) $this->config['on_value'] || true === $value || '1' === (string) $value;
		$stored = $is_on ? (string) $this->config['on_value'] : (string) $this->config['off_value'];

		$content  = '<label class="spider-boxes-switcher">';
		$content .= '<input type="hidden" name="' . esc_attr( $this->input_name() ) . '" value="' . esc_attr( (string) $this->config['off_value'] ) . '" />';
		$content .= '<input' . $this->get_attributes(
			array(
				'type'    => 'checkbox',
				'value'   => (string) $this->config['on_value'],
				'checked' => $is_on,
				'class'   => 'spider-boxes-switcher-input',
			)
		) . ' />';
		$content .= '<span class="spider-boxes-switcher-ui" aria-hidden="true"></span>';
		$content .= '<span class="screen-reader-text">' . esc_html( $stored ) . '</span>';
		$content .= '</label>';

		return $this->wrap_field( $content );
	}

	public function sanitize( mixed $value ): string {
		return ( (string) $value === (string) $this->config['on_value'] || true === $value || '1' === (string) $value )
			? (string) $this->config['on_value']
			: (string) $this->config['off_value'];
	}
}
