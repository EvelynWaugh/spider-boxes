<?php
/**
 * Media field.
 *
 * @package SpiderBoxes\Fields
 */

declare(strict_types=1);

namespace SpiderBoxes\Fields;

class MediaField extends BaseField {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'        => 'media',
				'multiple'    => false,
				'mime_types'  => array(),
				'button_text' => __( 'Choose Media', 'spider-boxes' ),
			)
		);
	}

	public function render( mixed $value = null ): string {
		$value    = $value ?? $this->config['value'];
		$multiple = (bool) $this->config['multiple'];
		if ( $multiple && ! is_array( $value ) ) {
			$value = ! empty( $value ) ? array( $value ) : array();
		} elseif ( ! $multiple && is_array( $value ) ) {
			$value = $value[0] ?? '';
		}

		if ( ! did_action( 'wp_enqueue_media' ) ) {
			wp_enqueue_media();
		}

		$content  = '<div class="spider-boxes-media-field" data-multiple="' . ( $multiple ? 'true' : 'false' ) . '" data-field-id="' . esc_attr( $this->id ) . '">';
		$content .= '<input type="hidden" name="' . esc_attr( $this->input_name( $multiple ) ) . '" value="' . esc_attr( is_array( $value ) ? implode( ',', array_map( 'strval', $value ) ) : (string) $value ) . '" class="spider-boxes-media-value" />';
		$content .= '<div class="spider-boxes-media-preview">';
		foreach ( (array) $value as $media_id ) {
			$content .= $this->render_media_item( $media_id );
		}
		$content .= '</div>';
		$content .= '<button type="button" class="button spider-boxes-media-upload">' . esc_html( (string) $this->config['button_text'] ) . '</button> ';
		$content .= '<button type="button" class="button spider-boxes-media-clear">' . esc_html__( 'Clear', 'spider-boxes' ) . '</button>';
		$content .= '</div>';

		return $this->wrap_field( $content );
	}

	private function render_media_item( mixed $media_id ): string {
		$media_id = (int) $media_id;
		if ( $media_id <= 0 ) {
			return '';
		}

		if ( wp_attachment_is_image( $media_id ) ) {
			return '<div class="spider-boxes-media-item" data-id="' . esc_attr( (string) $media_id ) . '">' . wp_get_attachment_image( $media_id, 'thumbnail' ) . '</div>';
		}

		return '<div class="spider-boxes-media-item" data-id="' . esc_attr( (string) $media_id ) . '">' . esc_html( get_the_title( $media_id ) ) . '</div>';
	}

	public function sanitize( mixed $value ): mixed {
		if ( $this->config['multiple'] ) {
			if ( is_string( $value ) ) {
				$value = array_filter( explode( ',', $value ) );
			}
			return array_values( array_map( 'intval', (array) $value ) );
		}

		return ! empty( $value ) ? (int) $value : '';
	}
}
