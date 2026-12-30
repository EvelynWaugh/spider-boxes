<?php
/**
 * Column component.
 *
 * @package SpiderBoxes\Components
 */

declare(strict_types=1);

namespace SpiderBoxes\Components;

class ColumnComponent extends BaseComponent {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'  => 'column',
				'width' => 'auto',
			)
		);
	}

	public function render( array $values = array() ): string {
		$width = (string) ( $this->config['width'] ?? 'auto' );
		$class = 'spider-boxes-column ' . $this->width_class( $width );
		if ( ! empty( $this->config['class'] ) ) {
			$class .= ' ' . $this->config['class'];
		}

		return '<div class="' . esc_attr( $class ) . '" data-component-id="' . esc_attr( $this->id ) . '">' . $this->render_fields( $values ) . '</div>';
	}

	private function width_class( string $width ): string {
		$map = array(
			'1/12'  => 'spider-boxes-col-1',
			'2/12'  => 'spider-boxes-col-2',
			'3/12'  => 'spider-boxes-col-3',
			'4/12'  => 'spider-boxes-col-4',
			'5/12'  => 'spider-boxes-col-5',
			'6/12'  => 'spider-boxes-col-6',
			'7/12'  => 'spider-boxes-col-7',
			'8/12'  => 'spider-boxes-col-8',
			'9/12'  => 'spider-boxes-col-9',
			'10/12' => 'spider-boxes-col-10',
			'11/12' => 'spider-boxes-col-11',
			'12/12' => 'spider-boxes-col-12',
			'auto'  => 'spider-boxes-col-auto',
		);

		return $map[ $width ] ?? 'spider-boxes-col-auto';
	}
}
