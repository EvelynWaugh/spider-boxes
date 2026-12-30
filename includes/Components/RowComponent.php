<?php
/**
 * Row component.
 *
 * @package SpiderBoxes\Components
 */

declare(strict_types=1);

namespace SpiderBoxes\Components;

class RowComponent extends BaseComponent {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'  => 'row',
				'gap'   => 'md',
				'align' => 'stretch',
			)
		);
	}

	public function render( array $values = array() ): string {
		$class  = 'spider-boxes-row spider-boxes-row-gap-' . sanitize_html_class( (string) $this->config['gap'] );
		$class .= ' spider-boxes-row-align-' . sanitize_html_class( (string) $this->config['align'] );
		if ( ! empty( $this->config['class'] ) ) {
			$class .= ' ' . $this->config['class'];
		}

		$html  = '<div class="' . esc_attr( $class ) . '" data-component-id="' . esc_attr( $this->id ) . '">';
		if ( ! empty( $this->config['title'] ) ) {
			$html .= '<h3 class="spider-boxes-row-title">' . esc_html( (string) $this->config['title'] ) . '</h3>';
		}
		$html .= '<div class="spider-boxes-row-columns">' . $this->render_children( $values ) . '</div>';
		$html .= '</div>';

		return $html;
	}
}
