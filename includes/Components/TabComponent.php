<?php
/**
 * Tab panel.
 *
 * @package SpiderBoxes\Components
 */

declare(strict_types=1);

namespace SpiderBoxes\Components;

class TabComponent extends BaseComponent {

	protected function get_defaults(): array {
		return array_merge(
			parent::get_defaults(),
			array(
				'type'   => 'tab',
				'active' => false,
			)
		);
	}

	public function render( array $values = array() ): string {
		$active = ! empty( $this->config['active'] );
		return '<div class="spider-boxes-tab-panel' . ( $active ? ' is-active' : '' ) . '" data-component-id="' . esc_attr( $this->id ) . '" role="tabpanel"' . ( $active ? '' : ' hidden' ) . '>' . $this->render_fields( $values ) . '</div>';
	}
}
