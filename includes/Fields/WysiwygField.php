<?php
/**
 * WYSIWYG field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class WysiwygField extends BaseField {

	protected function get_defaults(): array {
		return array_merge( parent::get_defaults(), array( 'type' => 'wysiwyg' ) );
	}

	public function render( mixed $value = null ): string {
		$value     = (string) ( $value ?? $this->config['value'] );
		$editor_id = preg_replace( '/[^a-zA-Z0-9_]/', '', str_replace( array( '[', ']', '-' ), '_', $this->id ) ) ?: 'spider_boxes_editor';

		ob_start();
		wp_editor(
			$value,
			$editor_id,
			array(
				'textarea_name' => $this->input_name(),
				'textarea_rows' => 8,
				'media_buttons' => true,
				'teeny'         => false,
			)
		);

		return $this->wrap_field( (string) ob_get_clean() );
	}

	public function sanitize( mixed $value ): string {
		return wp_kses_post( (string) $value );
	}
}
