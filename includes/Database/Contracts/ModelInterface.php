<?php
/**
 * Model contract.
 *
 * @package SpiderBoxes\Database\Contracts
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Contracts;

interface ModelInterface {

	/**
	 * @param array<string, mixed> $attributes Model attributes.
	 */
	public static function create( array $attributes = array() ): static;

	/**
	 * @param array<string, mixed> $row Database row.
	 */
	public static function from_database( array $row ): static;

	/**
	 * @param array<string, mixed> $attributes Attributes to fill.
	 */
	public function fill( array $attributes ): static;

	public function set_attribute( string $key, mixed $value ): static;

	public function get_attribute( string $key, mixed $default = null ): mixed;

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array;

	public function to_json(): string;

	/**
	 * @return array<string, mixed>
	 */
	public function to_database(): array;

	public function is_dirty(): bool;

	public function is_valid(): bool;
}
