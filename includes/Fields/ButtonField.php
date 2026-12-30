<?php
/**
 * Button field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class ButtonField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'        => 'button',
				'button_type' => 'button',
				'onclick'     => '',
			)
		);
	}

	public function render( mixed $value = null ): string {
		$label = (string) ( $this->config['label'] ?: $this->config['title'] ?: __( 'Button', 'spider-boxes' ) );
		$attrs = array(
			'type'  => (string) $this->config['button_type'],
			'class' => 'spider-boxes-button spider-boxes-button-primary',
		);
		if ( ! empty( $this->config['onclick'] ) ) {
			$attrs['onclick'] = (string) $this->config['onclick'];
		}

		return $this->wrap_field( '<button' . $this->get_attributes( $attrs ) . '>' . esc_html( $label ) . '</button>' );
	}

	public function sanitize( mixed $value ): string {
		return sanitize_text_field( (string) $value );
	}
}
