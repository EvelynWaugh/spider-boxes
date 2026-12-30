<?php
/**
 * Timestamp helpers.
 *
 * @package SpiderBoxes\Database\Traits
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Traits;

trait HasTimestamps {

	public function touch(): static {
		$this->set_attribute( 'updated_at', current_time( 'mysql' ) );
		return $this;
	}

	public function created_at_human(): string {
		$created = (string) $this->get_attribute( 'created_at', '' );
		return $created ? human_time_diff( strtotime( $created ) ) . ' ' . __( 'ago', 'spider-boxes' ) : '';
	}
}
