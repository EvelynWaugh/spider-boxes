<?php
/**
 * Field model.
 *
 * @package SpiderBoxes\Database\Models
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Models;

use Illuminate\Support\Collection;
use SpiderBoxes\Core\FieldFactory;
use SpiderBoxes\Core\FieldRegistry;
use SpiderBoxes\Fields\BaseField;

class Field extends BaseModel {

	protected string $repository = 'field';

	/**
	 * @var array<int, string>
	 */
	protected array $fillable = array(
		'slug',
		'type',
		'name',
		'title',
		'description',
		'context',
		'parent_type',
		'parent_id',
		'sort_order',
		'value',
		'settings',
		'is_active',
	);

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'value', 'settings' );

	protected bool $registry_field = false;

	/**
	 * @param array<string, mixed> $config Registry configuration.
	 */
	public static function from_registry( string $id, array $config ): self {
		$settings = is_array( $config['settings'] ?? null ) ? $config['settings'] : array();
		foreach ( $config as $key => $value ) {
			if ( ! in_array( $key, array( 'id', 'slug', 'type', 'name', 'title', 'description', 'context', 'parent_type', 'parent_id', 'sort_order', 'value', 'settings', 'is_active', 'created_at', 'updated_at' ), true ) ) {
				$settings[ $key ] = $value;
			}
		}

		$field = new self(
			array_merge(
				$config,
				array(
					'slug'     => $id,
					'name'     => $config['name'] ?? $id,
					'title'    => $config['title'] ?? $id,
					'type'     => $config['type'] ?? 'text',
					'settings' => $settings,
				)
			)
		);
		$field->registry_field = true;
		$field->set_attribute( 'id', $id );
		return $field;
	}

	public function is_registry_field(): bool {
		return $this->registry_field;
	}

	public function create_database_copy(): self {
		$copy = new self( $this->to_array() );
		$copy->registry_field = false;
		$copy->set_attribute( 'id', null );
		return $copy;
	}

	public function save(): bool {
		if ( $this->registry_field ) {
			return false;
		}

		if ( ! $this->get_attribute( 'slug' ) && $this->get_attribute( 'name' ) ) {
			$this->set_attribute( 'slug', sanitize_title( (string) $this->get_attribute( 'name' ) ) );
		}

		if ( ! $this->get_attribute( 'name' ) ) {
			$this->set_attribute( 'name', (string) $this->get_attribute( 'slug' ) );
		}

		return parent::save();
	}

	/**
	 * Flattened config used by field renderers.
	 *
	 * @return array<string, mixed>
	 */
	public function to_config(): array {
		$settings = $this->get_attribute( 'settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}

		return array_merge(
			$settings,
			array(
				'id'          => $this->get_attribute( 'slug', $this->get_attribute( 'id' ) ),
				'type'        => $this->get_attribute( 'type', 'text' ),
				'title'       => $this->get_attribute( 'title', '' ),
				'label'       => $settings['label'] ?? $this->get_attribute( 'title', '' ),
				'description' => $this->get_attribute( 'description', '' ),
				'value'       => $this->get_attribute( 'value', '' ),
				'context'     => $this->get_attribute( 'context', 'default' ),
			)
		);
	}

	public function get_field_instance(): ?BaseField {
		$factory = spider_boxes()->get( FieldFactory::class );
		return $factory->make( (string) $this->get_attribute( 'slug', $this->get_attribute( 'id' ) ), $this->to_config() );
	}

	public function supports( string $feature ): bool {
		$registry = spider_boxes()->get( FieldRegistry::class );
		$type     = $registry->get_field_type( (string) $this->get_attribute( 'type' ) );
		return is_array( $type ) && in_array( $feature, $type['supports'] ?? array(), true );
	}

	public function get_validated_value( mixed $value ): mixed {
		$instance = $this->get_field_instance();
		if ( ! $instance ) {
			return $value;
		}

		$validation = $instance->validate( $value );
		if ( is_wp_error( $validation ) ) {
			return $validation;
		}

		return $instance->sanitize( $value );
	}

	public function get_child_fields(): Collection {
		$fields = $this->to_config()['fields'] ?? array();
		if ( ! is_array( $fields ) ) {
			return collect();
		}

		return collect( $fields )->map(
			static function ( array $child, int|string $index ): self {
				$id = (string) ( $child['id'] ?? $child['slug'] ?? $index );
				return self::from_registry( $id, $child );
			}
		);
	}

	public function register_with_registry( string $id ): bool {
		return spider_boxes()->get( FieldRegistry::class )->register_field( $id, $this->to_config() );
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_validation_rules(): array {
		return array(
			'slug'  => 'required',
			'type'  => 'required',
			'title' => 'required',
		);
	}
}
