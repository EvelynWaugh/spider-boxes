<?php
/**
 * Component type repository.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

class ComponentTypeRepository extends BaseRepository {

	protected string $table = 'spider_boxes_component_types';

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'supports', 'children' );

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
}
