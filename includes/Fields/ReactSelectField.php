<?php
/**
 * React-select field. Renders a native select that the frontend bundle can enhance.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class ReactSelectField extends SelectField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'        => 'react-select',
				'async'       => false,
				'ajax_action' => '',
				'placeholder' => __( 'Choose an option...', 'spider-boxes' ),
			)
		);
	}

	public function render( mixed $value = null ): string {
		$html = parent::render( $value );
		return str_replace( 'spider-boxes-select-field', 'spider-boxes-select-field spider-boxes-react-select', $html );
	}
}
