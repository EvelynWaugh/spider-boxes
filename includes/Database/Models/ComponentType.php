<?php
/**
 * Component type model.
 *
 * @package SpiderBoxes\Database\Models
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Models;

class ComponentType extends BaseModel {

	protected string $repository = 'component_type';

	/**
	 * @var array<int, string>
	 */
	protected array $fillable = array(
		'type',
		'name',
		'class_name',
		'icon',
		'description',
		'category',
		'supports',
		'parent',
		'children',
		'sort_order',
		'is_active',
	);

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'supports', 'children' );
}
