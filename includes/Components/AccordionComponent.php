<?php
/**
 * Accordion component.
 *
 * @package SpiderBoxes\Components
 */

declare(strict_types=1);

namespace SpiderBoxes\Components;

class AccordionComponent extends BaseComponent {

	protected function get_defaults(): array {
		return array_merge( parent::get_defaults(), array( 'type' => 'accordion' ) );
	}

	public function render( array $values = array() ): string {
		$html  = '<div class="spider-boxes-accordion" data-component-id="' . esc_attr( $this->id ) . '">';
		if ( ! empty( $this->config['title'] ) ) {
			$html .= '<h3 class="spider-boxes-accordion-title">' . esc_html( (string) $this->config['title'] ) . '</h3>';
		}
		$html .= $this->render_children( $values );
		$html .= '</div>';

		return $html;
	}
}
