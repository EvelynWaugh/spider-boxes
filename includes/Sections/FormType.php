<?php
/**
 * Form section.
 *
 * @package SpiderBoxes\Sections
 */

declare(strict_types=1);

namespace SpiderBoxes\Sections;

class FormType extends BaseSection {

	public function render( array $values = array() ): string {
		$settings = is_array( $this->config['settings'] ?? null ) ? $this->config['settings'] : array();
		$action   = (string) ( $settings['action'] ?? '' );
		$method   = strtolower( (string) ( $settings['method'] ?? 'post' ) );

		$html  = '<form class="spider-boxes-form" method="' . esc_attr( $method ) . '" action="' . esc_url( $action ) . '">';
		$html .= '<div class="spider-boxes-section-content">' . $this->render_tree( $values ) . '</div>';
		$html .= '<p><button type="submit" class="button button-primary">' . esc_html__( 'Submit', 'spider-boxes' ) . '</button></p>';
		$html .= '</form>';

		return $html;
	}
}
