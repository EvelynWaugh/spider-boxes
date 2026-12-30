<?php
/**
 * Lightweight validation trait.
 *
 * @package SpiderBoxes\Database\Traits
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Traits;

trait Validatable {

	/**
	 * @var array<int, string>
	 */
	protected array $validation_errors = array();

	/**
	 * @param array<string, mixed>|null $data Optional data to validate.
	 */
	public function validate( ?array $data = null ): bool {
		$data ??= $this->attributes;
		$this->validation_errors = array();

		foreach ( $this->get_validation_rules() as $field => $rules ) {
			$value = $data[ $field ] ?? null;
			foreach ( explode( '|', (string) $rules ) as $rule ) {
				if ( 'required' === $rule && ( null === $value || '' === $value ) ) {
					$this->validation_errors[] = sprintf( '%s is required.', $field );
				}
			}
		}

		return array() === $this->validation_errors;
	}

	public function is_valid(): bool {
		return $this->validate();
	}

	/**
	 * @return array<int, string>
	 */
	public function get_validation_errors(): array {
		return $this->validation_errors;
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_validation_rules(): array {
		return array();
	}
}
