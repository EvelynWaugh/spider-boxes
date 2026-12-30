<?php
/**
 * Repository integration tests.
 *
 * @package SpiderBoxes\Tests
 */

declare(strict_types=1);

namespace SpiderBoxes\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Repositories\FieldRepository;

final class RepositoryTest extends TestCase {

	public function test_schema_version_is_current(): void {
		$this->assertSame( '2.0.0', get_option( 'spider_boxes_db_version' ) );
	}

	public function test_default_field_types_are_seeded(): void {
		$types = DatabaseManager::get_repository( 'field_type' )->all()->pluck( 'type' )->all();
		$this->assertContains( 'text', $types );
		$this->assertContains( 'repeater', $types );
	}

	public function test_field_create_returns_insert_id_and_enforces_unique_slug(): void {
		$repo = DatabaseManager::get_repository( 'field' );
		$this->assertInstanceOf( FieldRepository::class, $repo );

		$slug = DatabaseManager::unique_slug( 'field', 'phpunit-field' );
		$id   = $repo->create(
			array(
				'slug'        => $slug,
				'type'        => 'text',
				'name'        => $slug,
				'title'       => 'PHPUnit Field',
				'description' => '',
				'context'     => 'default',
				'parent_type' => '',
				'parent_id'   => 0,
				'sort_order'  => 0,
				'value'       => '',
				'settings'    => array( 'placeholder' => 'Hi' ),
				'is_active'   => 1,
			)
		);

		$this->assertIsInt( $id );
		$this->assertGreaterThan( 0, $id );
		$this->assertTrue( $repo->slug_exists( $slug ) );

		$found = $repo->find_by_id_or_slug( $slug );
		$this->assertSame( 'PHPUnit Field', $found['title'] );
		$this->assertSame( 'Hi', $found['settings']['placeholder'] );

		$repo->delete( $id );
	}

	public function test_filters_do_not_treat_limit_as_column(): void {
		$repo = DatabaseManager::get_repository( 'field' );
		$rows = $repo->all(
			array(
				'_limit'  => 1,
				'_offset' => 0,
			)
		);
		$this->assertLessThanOrEqual( 1, $rows->count() );
	}
}
