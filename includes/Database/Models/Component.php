<?php
/**
 * Component model.
 *
 * @package SpiderBoxes\Database\Models
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Models;

class Component extends BaseModel {

	protected string $repository = 'component';

	/**
	 * @var array<int, string>
	 */
	protected array $fillable = array(
		'slug',
		'type',
		'title',
		'description',
		'context',
		'section_id',
		'parent_id',
		'sort_order',
		'settings',
		'is_active',
	);

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'settings' );

	/**
	 * Flattened config used by component renderers.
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
				'type'        => $this->get_attribute( 'type' ),
				'title'       => $this->get_attribute( 'title', '' ),
				'description' => $this->get_attribute( 'description', '' ),
			)
		);
	}

	/**
	 * @return array<string, string>
	 */
	protected function get_validation_rules(): array {
		return array(
			'slug' => 'required',
			'type' => 'required',
		);
	}
}
