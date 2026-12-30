<?php
/**
 * Generates configuration form schemas for field, component, and section types.
 *
 * @package SpiderBoxes\Core
 */

declare(strict_types=1);

namespace SpiderBoxes\Core;

class FieldConfigGenerator {

	/**
	 * @param array<string, mixed> $field_type_config Type config.
	 * @param array<string, mixed> $existing_config Existing values.
	 * @return array<int, array<string, mixed>>
	 */
	public function generate_config_fields( array $field_type_config, array $existing_config = array() ): array {
		$fields = $this->base_fields( $existing_config );

		foreach ( (array) ( $field_type_config['supports'] ?? array() ) as $support ) {
			$fields = array_merge( $fields, $this->support_fields( (string) $support, $existing_config ) );
		}

		return apply_filters( 'spider_boxes_field_config_fields', $fields, $field_type_config, $existing_config );
	}

	/**
	 * @param array<string, mixed> $type_config Type config.
	 * @param array<string, mixed> $existing Existing values.
	 * @return array<int, array<string, mixed>>
	 */
	public function generate_component_config_fields( array $type_config, array $existing = array() ): array {
		$fields = array(
			$this->text( 'title', __( 'Title', 'spider-boxes' ), $existing['title'] ?? '' ),
			$this->textarea( 'description', __( 'Description', 'spider-boxes' ), $existing['description'] ?? '' ),
		);

		foreach ( (array) ( $type_config['supports'] ?? array() ) as $support ) {
			$fields = array_merge( $fields, $this->support_fields( (string) $support, $existing ) );
		}

		return $fields;
	}

	/**
	 * @param array<string, mixed> $type_config Type config.
	 * @param array<string, mixed> $existing Existing values.
	 * @return array<int, array<string, mixed>>
	 */
	public function generate_section_config_fields( array $type_config, array $existing = array() ): array {
		$fields = array(
			$this->text( 'title', __( 'Title', 'spider-boxes' ), $existing['title'] ?? '' ),
			$this->textarea( 'description', __( 'Description', 'spider-boxes' ), $existing['description'] ?? '' ),
			array(
				'id'      => 'context',
				'type'    => 'select',
				'title'   => __( 'Context', 'spider-boxes' ),
				'value'   => $existing['context'] ?? 'post',
				'options' => array(
					'post'     => __( 'Post', 'spider-boxes' ),
					'term'     => __( 'Term', 'spider-boxes' ),
					'user'     => __( 'User', 'spider-boxes' ),
					'comment'  => __( 'Comment', 'spider-boxes' ),
					'settings' => __( 'Settings', 'spider-boxes' ),
				),
			),
			$this->text( 'screen', __( 'Screen', 'spider-boxes' ), $existing['screen'] ?? 'post' ),
		);

		foreach ( (array) ( $type_config['supports'] ?? array() ) as $support ) {
			$fields = array_merge( $fields, $this->support_fields( (string) $support, $existing ) );
		}

		return $fields;
	}

	/**
	 * @param array<string, mixed> $existing Existing values.
	 * @return array<int, array<string, mixed>>
	 */
	private function base_fields( array $existing ): array {
		return array(
			$this->text( 'title', __( 'Label', 'spider-boxes' ), $existing['title'] ?? $existing['label'] ?? '', true ),
			$this->text( 'slug', __( 'Slug', 'spider-boxes' ), $existing['slug'] ?? $existing['name'] ?? '' ),
			$this->textarea( 'description', __( 'Description', 'spider-boxes' ), $existing['description'] ?? '' ),
			array(
				'id'    => 'required',
				'type'  => 'checkbox',
				'title' => __( 'Required', 'spider-boxes' ),
				'value' => $existing['required'] ?? false,
			),
		);
	}

	/**
	 * @param array<string, mixed> $existing Existing values.
	 * @return array<int, array<string, mixed>>
	 */
	private function support_fields( string $support, array $existing ): array {
		return match ( $support ) {
			'placeholder' => array( $this->text( 'placeholder', __( 'Placeholder', 'spider-boxes' ), $existing['placeholder'] ?? '' ) ),
			'rows'        => array( $this->number( 'rows', __( 'Rows', 'spider-boxes' ), $existing['rows'] ?? 4 ) ),
			'options'     => array(
				array(
					'id'          => 'options',
					'type'        => 'textarea',
					'title'       => __( 'Options', 'spider-boxes' ),
					'description' => __( 'One option per line as value|label', 'spider-boxes' ),
					'value'       => $this->options_to_text( $existing['options'] ?? array() ),
				),
			),
			'multiple'    => array(
				array(
					'id'    => 'multiple',
					'type'  => 'checkbox',
					'title' => __( 'Allow multiple', 'spider-boxes' ),
					'value' => $existing['multiple'] ?? false,
				),
			),
			'min'         => array( $this->number( 'min', __( 'Minimum', 'spider-boxes' ), $existing['min'] ?? '' ) ),
			'max'         => array( $this->number( 'max', __( 'Maximum', 'spider-boxes' ), $existing['max'] ?? '' ) ),
			'step'        => array( $this->number( 'step', __( 'Step', 'spider-boxes' ), $existing['step'] ?? 1 ) ),
			'mime_types'  => array( $this->text( 'mime_types', __( 'MIME types', 'spider-boxes' ), is_array( $existing['mime_types'] ?? null ) ? implode( ',', $existing['mime_types'] ) : (string) ( $existing['mime_types'] ?? '' ) ) ),
			'fields'      => array(
				array(
					'id'          => 'fields',
					'type'        => 'textarea',
					'title'       => __( 'Subfields JSON', 'spider-boxes' ),
					'description' => __( 'JSON array of nested field configs.', 'spider-boxes' ),
					'value'       => is_array( $existing['fields'] ?? null ) ? wp_json_encode( $existing['fields'] ) : (string) ( $existing['fields'] ?? '[]' ),
				),
			),
			'width'       => array(
				array(
					'id'      => 'width',
					'type'    => 'select',
					'title'   => __( 'Width', 'spider-boxes' ),
					'value'   => $existing['width'] ?? 'auto',
					'options' => array(
						'auto' => 'Auto',
						'3/12' => '25%',
						'4/12' => '33%',
						'6/12' => '50%',
						'8/12' => '66%',
						'12/12'=> '100%',
					),
				),
			),
			'gap'         => array( $this->text( 'gap', __( 'Gap', 'spider-boxes' ), $existing['gap'] ?? 'md' ) ),
			'align'       => array( $this->text( 'align', __( 'Align', 'spider-boxes' ), $existing['align'] ?? 'stretch' ) ),
			'collapsed'   => array(
				array(
					'id'    => 'collapsed',
					'type'  => 'checkbox',
					'title' => __( 'Collapsed', 'spider-boxes' ),
					'value' => $existing['collapsed'] ?? false,
				),
			),
			'collapsible' => array(
				array(
					'id'    => 'collapsible',
					'type'  => 'checkbox',
					'title' => __( 'Collapsible', 'spider-boxes' ),
					'value' => $existing['collapsible'] ?? false,
				),
			),
			'onclick'     => array( $this->text( 'onclick', __( 'On click', 'spider-boxes' ), $existing['onclick'] ?? '' ) ),
			'format'      => array( $this->text( 'format', __( 'Format', 'spider-boxes' ), $existing['format'] ?? 'Y-m-d\TH:i' ) ),
			'async'       => array(
				array(
					'id'    => 'async',
					'type'  => 'checkbox',
					'title' => __( 'Async options', 'spider-boxes' ),
					'value' => $existing['async'] ?? false,
				),
			),
			'ajax_action' => array( $this->text( 'ajax_action', __( 'AJAX action', 'spider-boxes' ), $existing['ajax_action'] ?? '' ) ),
			'action'      => array( $this->text( 'action', __( 'Form action', 'spider-boxes' ), $existing['action'] ?? '' ) ),
			'method'      => array( $this->text( 'method', __( 'Form method', 'spider-boxes' ), $existing['method'] ?? 'post' ) ),
			default       => array(),
		};
	}

	/**
	 * @return array<string, mixed>
	 */
	private function text( string $id, string $title, mixed $value, bool $required = false ): array {
		return array(
			'id'       => $id,
			'type'     => 'text',
			'title'    => $title,
			'value'    => $value,
			'required' => $required,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function textarea( string $id, string $title, mixed $value ): array {
		return array(
			'id'    => $id,
			'type'  => 'textarea',
			'title' => $title,
			'value' => $value,
			'rows'  => 3,
		);
	}

	/**
	 * @return array<string, mixed>
	 */
	private function number( string $id, string $title, mixed $value ): array {
		return array(
			'id'    => $id,
			'type'  => 'number',
			'title' => $title,
			'value' => $value,
		);
	}

	private function options_to_text( mixed $options ): string {
		if ( is_string( $options ) ) {
			return $options;
		}
		if ( ! is_array( $options ) ) {
			return '';
		}

		$lines = array();
		foreach ( $options as $value => $label ) {
			$lines[] = is_array( $label ) ? ( $label['value'] ?? $value ) . '|' . ( $label['label'] ?? '' ) : $value . '|' . $label;
		}

		return implode( "\n", $lines );
	}
}
