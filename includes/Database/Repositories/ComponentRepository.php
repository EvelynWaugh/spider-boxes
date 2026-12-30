<?php
/**
 * Component repository.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

use Illuminate\Support\Collection;
use StellarWP\DB\DB;

class ComponentRepository extends BaseRepository {

	protected string $table = 'spider_boxes_components';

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
		'section_id',
		'parent_id',
		'sort_order',
		'settings',
		'is_active',
	);

	public function for_section( int $section_id ): Collection {
		return $this->all(
			array(
				'section_id' => $section_id,
				'_order_by'  => 'sort_order',
			)
		);
	}

	public function delete_for_section( int $section_id ): void {
		DB::table( $this->table )
			->where( 'section_id', $section_id )
			->delete();
	}
}
