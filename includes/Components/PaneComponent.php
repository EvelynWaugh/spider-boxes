<?php
/**
 * Accordion pane.
 *
 * @package SpiderBoxes\Components
 */

declare(strict_types=1);

namespace SpiderBoxes\Components;

class PaneComponent extends BaseComponent {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'      => 'pane',
				'collapsed' => false,
			)
		);
	}

	public function render( array $values = array() ): string {
		$collapsed = ! empty( $this->config['collapsed'] );
		$html      = '<div class="spider-boxes-pane' . ( $collapsed ? ' is-collapsed' : '' ) . '" data-component-id="' . esc_attr( $this->id ) . '">';
		$html     .= '<button type="button" class="spider-boxes-pane-toggle" aria-expanded="' . ( $collapsed ? 'false' : 'true' ) . '">' . esc_html( (string) ( $this->config['title'] ?: __( 'Pane', 'spider-boxes' ) ) ) . '</button>';
		$html     .= '<div class="spider-boxes-pane-content"' . ( $collapsed ? ' hidden' : '' ) . '>' . $this->render_fields( $values ) . '</div>';
		$html     .= '</div>';

		return $html;
	}
}
