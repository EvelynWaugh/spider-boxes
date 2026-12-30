<?php
/**
 * Section model.
 *
 * @package SpiderBoxes\Database\Models
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Models;

class Section extends BaseModel {

	protected string $repository = 'section';

	/**
	 * @var array<int, string>
	 */
	protected array $fillable = array(
		'slug',
		'type',
		'title',
		'description',
		'context',
		'screen',
		'priority',
		'sort_order',
		'settings',
		'is_active',
	);

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'settings' );

	/**
	 * @return array<string, string>
	 */
	protected function get_validation_rules(): array {
		return array(
			'slug'  => 'required',
			'title' => 'required',
			'type'  => 'required',
		);
	}
}
