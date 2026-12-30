<?php
/**
 * Section type model.
 *
 * @package SpiderBoxes\Database\Models
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Models;

class SectionType extends BaseModel {

	protected string $repository = 'section_type';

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

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'supports' );
}
