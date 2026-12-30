<?php
/**
 * Tabs component.
 *
 * @package SpiderBoxes\Components
 */

declare(strict_types=1);

namespace SpiderBoxes\Components;

class TabsComponent extends BaseComponent {

	protected function get_defaults(): array {
		return array_merge( parent::get_defaults(), array( 'type' => 'tabs' ) );
	}

	public function render( array $values = array() ): string {
		$children = is_array( $this->config['children'] ?? null ) ? $this->config['children'] : array();
		$html     = '<div class="spider-boxes-tabs" data-component-id="' . esc_attr( $this->id ) . '">';
		$html    .= '<div class="spider-boxes-tab-list" role="tablist">';

		foreach ( $children as $index => $child ) {
			$child_id = (string) ( $child['slug'] ?? $child['id'] ?? $index );
			$active   = 0 === (int) $index || ! empty( $child['active'] ) || ! empty( $child['settings']['active'] );
			$html    .= '<button type="button" class="spider-boxes-tab-button' . ( $active ? ' is-active' : '' ) . '" data-tab="' . esc_attr( $child_id ) . '" role="tab">' . esc_html( (string) ( $child['title'] ?? $child_id ) ) . '</button>';
		}

		$html .= '</div><div class="spider-boxes-tab-panels">' . $this->render_children( $values ) . '</div></div>';

		return $html;
	}
}
