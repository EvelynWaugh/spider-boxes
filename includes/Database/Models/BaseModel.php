<?php
/**
 * Base model.
 *
 * @package SpiderBoxes\Database\Models
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Models;

use SpiderBoxes\Database\Contracts\ModelInterface;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Traits\HasTimestamps;
use SpiderBoxes\Database\Traits\Serializable;
use SpiderBoxes\Database\Traits\Validatable;

abstract class BaseModel implements ModelInterface {

	use HasTimestamps;
	use Serializable;
	use Validatable;

	/**
	 * @var array<string, mixed>
	 */
	protected array $attributes = array();

	/**
	 * @var array<string, mixed>
	 */
	protected array $original = array();

	/**
	 * @var array<int, string>
	 */
	protected array $fillable = array();

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array();

	protected string $repository = '';

	/**
	 * @param array<string, mixed> $attributes Model attributes.
	 */
	public function __construct( array $attributes = array() ) {
		$this->fill( $attributes );
		$this->original = $this->attributes;
	}

	public function __get( string $key ): mixed {
		return $this->get_attribute( $key );
	}

	public function __set( string $key, mixed $value ): void {
		$this->set_attribute( $key, $value );
	}

	public function __isset( string $key ): bool {
		return isset( $this->attributes[ $key ] );
	}

	/**
	 * @param array<string, mixed> $attributes Model attributes.
	 */
	public static function create( array $attributes = array() ): static {
		return new static( $attributes );
	}

	/**
	 * @param array<string, mixed> $row Database row.
	 */
	public static function from_database( array $row ): static {
		$model = new static();
		$model->attributes = $row;
		$model->unserialize_attributes();
		$model->original = $model->attributes;
		return $model;
	}

	/**
	 * @param array<string, mixed> $attributes Attributes to fill.
	 */
	public function fill( array $attributes ): static {
		foreach ( $attributes as $key => $value ) {
			if ( in_array( $key, $this->fillable, true ) || in_array( $key, array( 'id', 'created_at', 'updated_at' ), true ) ) {
				$this->attributes[ $key ] = $value;
			}
		}

		return $this;
	}

	public function set_attribute( string $key, mixed $value ): static {
		$this->attributes[ $key ] = $value;
		return $this;
	}

	public function get_attribute( string $key, mixed $default = null ): mixed {
		return $this->attributes[ $key ] ?? $default;
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return $this->attributes;
	}

	public function to_json(): string {
		return (string) wp_json_encode( $this->to_array() );
	}

	/**
	 * @return array<string, mixed>
	 */
	public function to_database(): array {
		$data = array();
		foreach ( $this->fillable as $field ) {
			if ( array_key_exists( $field, $this->attributes ) ) {
				$data[ $field ] = $this->attributes[ $field ];
			}
		}

		return $this->prepare_serializable_for_database( $data );
	}

	public function is_dirty(): bool {
		return $this->attributes !== $this->original;
	}

	public function save(): bool {
		$repo = DatabaseManager::get_repository( $this->repository );
		$id   = $this->get_attribute( 'id' );

		if ( $id ) {
			$saved = $repo->update( (int) $id, $this->to_database() );
			if ( $saved ) {
				$this->original = $this->attributes;
			}
			return $saved;
		}

		$insert_id = $repo->create( $this->to_database() );
		if ( false === $insert_id ) {
			return false;
		}

		$this->set_attribute( 'id', $insert_id );
		$this->original = $this->attributes;
		return true;
	}

	public function delete(): bool {
		$id = $this->get_attribute( 'id' );
		if ( ! $id ) {
			return false;
		}

		return DatabaseManager::get_repository( $this->repository )->delete( (int) $id );
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_validation_rules(): array {
		return array();
	}
}
