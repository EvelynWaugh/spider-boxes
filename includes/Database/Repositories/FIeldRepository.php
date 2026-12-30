<?php
/**
 * Field repository.
 *
 * @package SpiderBoxes\Database\Repositories
 */

declare(strict_types=1);

namespace SpiderBoxes\Database\Repositories;

use Illuminate\Support\Collection;
use StellarWP\DB\DB;

class FieldRepository extends BaseRepository {

	protected string $table = 'spider_boxes_fields';

	/**
	 * @var array<int, string>
	 */
	protected array $serializable = array( 'value', 'settings' );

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

	public function search( string $term ): Collection {
		$rows = DB::table( $this->table )
			->whereLike( 'title', '%' . $term . '%' )
			->orWhereLike( 'slug', '%' . $term . '%' )
			->getAll( ARRAY_A );

		if ( ! $rows ) {
			return collect();
		}

		return collect( $rows )->map( fn( array $row ): array => $this->unserialize_data( $row ) )->values();
	}

	public function for_parent( string $parent_type, int $parent_id ): Collection {
		return $this->all(
			array(
				'parent_type' => $parent_type,
				'parent_id'   => $parent_id,
				'_order_by'   => 'sort_order',
			)
		);
	}

	public function library(): Collection {
		return $this->all(
			array(
				'parent_type' => '',
				'_order_by'   => 'title',
			)
		);
	}

	public function delete_for_section_tree( int $section_id, array $component_ids ): void {
		DB::table( $this->table )
			->where( 'parent_type', 'section' )
			->where( 'parent_id', $section_id )
			->delete();

		if ( array() !== $component_ids ) {
			DB::table( $this->table )
				->where( 'parent_type', 'component' )
				->whereIn( 'parent_id', $component_ids )
				->delete();
		}
	}
}
