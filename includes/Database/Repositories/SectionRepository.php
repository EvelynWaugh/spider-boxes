<?php
/**
 * Section repository.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

use Illuminate\Support\Collection;

class SectionRepository extends BaseRepository {

	protected string $table = 'spider_boxes_sections';

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'settings' );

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

	public function for_screen( string $context, string $screen ): Collection {
		return $this->all(
			array(
				'context'   => $context,
				'screen'    => $screen,
				'is_active' => 1,
				'_order_by' => 'sort_order',
			)
		);
	}
}
