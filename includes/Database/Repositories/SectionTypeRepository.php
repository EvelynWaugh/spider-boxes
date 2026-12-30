<?php
/**
 * Section type repository.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

class SectionTypeRepository extends BaseRepository {

	protected string $table = 'spider_boxes_section_types';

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
