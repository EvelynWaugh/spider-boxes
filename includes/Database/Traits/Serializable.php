<?php
/**
 * Serializable attribute helpers.
 *
 * @package SpiderBoxes\Database\Traits
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Traits;

trait Serializable {

	protected function unserialize_attributes(): static {
		foreach ( $this->serializable as $field ) {
			if ( ! isset( $this->attributes[ $field ] ) ) {
				continue;
			}

			$value = maybe_unserialize( $this->attributes[ $field ] );
			$this->attributes[ $field ] = $value;
		}

		return $this;
	}

	/**
	 * @param array<string, mixed> $data Data to serialize.
	 * @return array<string, mixed>
	 */
	protected function prepare_serializable_for_database( array $data ): array {
		foreach ( $this->serializable as $field ) {
			if ( isset( $data[ $field ] ) && ( is_array( $data[ $field ] ) || is_object( $data[ $field ] ) ) ) {
				$data[ $field ] = maybe_serialize( $data[ $field ] );
			}
		}

		return $data;
	}
}
