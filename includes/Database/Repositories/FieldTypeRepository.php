<?php
/**
 * Field type repository.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

class FieldTypeRepository extends BaseRepository {

	protected string $table = 'spider_boxes_field_types';

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'supports' );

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
		'sort_order',
		'is_active',
	);
}
