<?php
/**
 * Standard meta box section.
 *
 * @package SpiderBoxes\Sections
 */

declare(strict_types=1);

namespace SpiderBoxes\Sections;

class SectionType extends BaseSection {

	public function render( array $values = array() ): string {
		$settings    = is_array( $this->config['settings'] ?? null ) ? $this->config['settings'] : array();
		$collapsible = ! empty( $settings['collapsible'] ) || ! empty( $this->config['collapsible'] );
		$collapsed   = ! empty( $settings['collapsed'] ) || ! empty( $this->config['collapsed'] );

		$html  = '<div class="spider-boxes-section" data-section-id="' . esc_attr( (string) ( $this->config['slug'] ?? $this->config['id'] ?? '' ) ) . '">';
		if ( ! empty( $this->config['description'] ) ) {
			$html .= '<p class="spider-boxes-section-description">' . esc_html( (string) $this->config['description'] ) . '</p>';
		}
		$html .= '<div class="spider-boxes-section-content"' . ( $collapsible && $collapsed ? ' hidden' : '' ) . '>';
		$html .= $this->render_tree( $values );
		$html .= '</div></div>';

		return $html;
	}
}
