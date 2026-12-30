<?php
/**
 * Repeater field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

use SpiderBoxes\Core\FieldFactory;

class RepeaterField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'            => 'repeater',
				'fields'          => array(),
				'min'             => 0,
				'max'             => 0,
				'add_button_text' => __( 'Add item', 'spider-boxes' ),
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value  = $value ?? $this->config['value'];
		$fields = is_array( $this->config['fields'] ) ? $this->config['fields'] : array();
		if ( ! is_array( $value ) ) {
			$value = array();
		}

		$min = (int) $this->config['min'];
		while ( count( $value ) < $min ) {
			$value[] = array();
		}

		$factory = spider_boxes()->get( FieldFactory::class );
		$content = '<div class="spider-boxes-repeater" data-field-id="' . esc_attr( $this->id ) . '" data-min="' . esc_attr( (string) $min ) . '" data-max="' . esc_attr( (string) $this->config['max'] ) . '">';
		$content .= '<div class="spider-boxes-repeater-items">';

		foreach ( $value as $index => $item_value ) {
			$content .= $this->render_item( $factory, (int) $index, is_array( $item_value ) ? $item_value : array(), $fields );
		}

		$content .= '</div>';
		$content .= '<button type="button" class="button spider-boxes-repeater-add">' . esc_html( (string) $this->config['add_button_text'] ) . '</button>';
		$content .= '<template class="spider-boxes-repeater-template">' . $this->render_item( $factory, 9999, array(), $fields ) . '</template>';
		$content .= '</div>';

		return $this->wrap_field( $content );
	}

	/**
	 * @param array<string, mixed>             $item_value Row values.
	 * @param array<int, array<string, mixed>> $fields Subfield configs.
	 */
	private function render_item( FieldFactory $factory, int $index, array $item_value, array $fields ): string {
		$content  = '<div class="spider-boxes-repeater-item" data-index="' . esc_attr( (string) $index ) . '">';
		$content .= '<div class="spider-boxes-repeater-item-fields">';

		foreach ( $fields as $child ) {
			$child_id  = (string) ( $child['slug'] ?? $child['id'] ?? $child['name'] ?? '' );
			$render_id = $this->id . '_' . $index . '_' . $child_id;
			$field     = $factory->make( $render_id, $child );
			if ( ! $field ) {
				continue;
			}
			$child_value = $item_value[ $child_id ] ?? ( $child['value'] ?? '' );
			$html        = $field->render( $child_value );
			$html        = str_replace(
				'name="spider_boxes[' . $render_id . ']"',
				'name="spider_boxes[' . $this->id . '][' . $index . '][' . $child_id . ']"',
				$html
			);
			$html        = str_replace(
				'name="spider_boxes[' . $render_id . '][]"',
				'name="spider_boxes[' . $this->id . '][' . $index . '][' . $child_id . '][]"',
				$html
			);
			$content    .= $html;
		}

		$content .= '</div>';
		$content .= '<button type="button" class="button spider-boxes-repeater-remove">' . esc_html__( 'Remove', 'spider-boxes' ) . '</button>';
		$content .= '</div>';

		return $content;
	}

	public function sanitize( mixed $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$factory   = spider_boxes()->get( FieldFactory::class );
		$fields    = is_array( $this->config['fields'] ) ? $this->config['fields'] : array();
		$sanitized = array();

		foreach ( $value as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$row = array();
			foreach ( $fields as $child ) {
				$child_id = (string) ( $child['slug'] ?? $child['id'] ?? $child['name'] ?? '' );
				$field    = $factory->make( $child_id, $child );
				if ( $field && array_key_exists( $child_id, $item ) ) {
					$row[ $child_id ] = $field->sanitize( $item[ $child_id ] );
				}
			}
			$sanitized[] = $row;
		}

		return $sanitized;
	}
}
