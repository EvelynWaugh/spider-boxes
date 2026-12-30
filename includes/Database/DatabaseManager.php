<?php
/**
 * Database facade over repositories.
 *
 * @package SpiderBoxes\Database
 */

declare(strict_types=1);

namespace SpiderBoxes\Database;

use SpiderBoxes\Database\Repositories\BaseRepository;
use SpiderBoxes\Database\Repositories\ComponentRepository;
use SpiderBoxes\Database\Repositories\ComponentTypeRepository;
use SpiderBoxes\Database\Repositories\FieldRepository;
use SpiderBoxes\Database\Repositories\FieldTypeRepository;
use SpiderBoxes\Database\Repositories\MetaRepository;
use SpiderBoxes\Database\Repositories\SectionRepository;
use SpiderBoxes\Database\Repositories\SectionTypeRepository;

final class DatabaseManager {

	/**
	 * @var array<string, BaseRepository>
	 */
	private static array $repositories = array();

	public static function migrate( bool $force = false ): void {
		$current = (string) get_option( 'spider_boxes_db_version', '0' );

		if ( $force || version_compare( $current, Schema::VERSION, '<' ) ) {
			Schema::install();
		}

	}

	public static function create_tables(): void {
		self::migrate();
	}

	public static function get_repository( string $name ): BaseRepository {
		if ( isset( self::$repositories[ $name ] ) ) {
			return self::$repositories[ $name ];
		}

		self::$repositories[ $name ] = match ( $name ) {
			'field'          => new FieldRepository(),
			'field_type'     => new FieldTypeRepository(),
			'component'      => new ComponentRepository(),
			'component_type' => new ComponentTypeRepository(),
			'section'        => new SectionRepository(),
			'section_type'   => new SectionTypeRepository(),
			'meta'           => new MetaRepository(),
			default          => throw new \InvalidArgumentException( sprintf( 'Unknown repository: %s', $name ) ),
		};

		return self::$repositories[ $name ];
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_all_fields( string $context = '' ): array {
		$filters = array( '_order_by' => 'sort_order' );
		if ( '' !== $context ) {
			$filters['context'] = $context;
		}

		return self::get_repository( 'field' )->all( $filters )->all();
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public static function get_db_field_types(): array {
		return self::get_repository( 'field_type' )->all( array( 'is_active' => 1, '_order_by' => 'sort_order' ) )->all();
	}

	/**
	 * @return array<string, mixed>|null
	 */
	public static function get_field_config( int|string $field_id ): ?array {
		return self::get_repository( 'field' )->find_by_id_or_slug( $field_id );
	}

	public static function save_meta( int $object_id, string $object_type, string $meta_key, mixed $meta_value, string $context = 'default' ): bool {
		$repo = self::get_repository( 'meta' );
		assert( $repo instanceof MetaRepository );
		return $repo->save_value( $object_id, $object_type, $meta_key, $meta_value, $context );
	}

	public static function get_meta( int $object_id, string $object_type, string $meta_key, string $context = 'default' ): mixed {
		$repo = self::get_repository( 'meta' );
		assert( $repo instanceof MetaRepository );
		return $repo->get_value( $object_id, $object_type, $meta_key, $context );
	}

	public static function unique_slug( string $repository, string $base, ?int $ignore_id = null ): string {
		$repo = self::get_repository( $repository );
		$slug = sanitize_title( $base );
		if ( '' === $slug ) {
			$slug = $repository;
		}

		$candidate = $slug;
		$i         = 2;
		while ( $repo->slug_exists( $candidate, $ignore_id ) ) {
			$candidate = $slug . '-' . $i;
			++$i;
		}

		return $candidate;
	}
}
