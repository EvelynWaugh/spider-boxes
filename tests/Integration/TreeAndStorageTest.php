<?php
/**
 * Tree, storage, and permission tests.
 *
 * @package SpiderBoxes\Tests
 */

declare(strict_types=1);

namespace SpiderBoxes\Tests\Integration;

use PHPUnit\Framework\TestCase;
use SpiderBoxes\API\Middleware\PermissionMiddleware;
use SpiderBoxes\Core\TreeService;
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Storage\CustomTableStorage;
use SpiderBoxes\Storage\WpMetaStorage;
use WP_REST_Request;

final class TreeAndStorageTest extends TestCase {

	private int $section_id = 0;

	protected function tearDown(): void {
		if ( $this->section_id ) {
			$component_repo = DatabaseManager::get_repository( 'component' );
			$field_repo     = DatabaseManager::get_repository( 'field' );
			assert( $component_repo instanceof \SpiderBoxes\Database\Repositories\ComponentRepository );
			assert( $field_repo instanceof \SpiderBoxes\Database\Repositories\FieldRepository );
			$ids = $component_repo->for_section( $this->section_id )->pluck( 'id' )->all();
			$field_repo->delete_for_section_tree( $this->section_id, $ids );
			$component_repo->delete_for_section( $this->section_id );
			DatabaseManager::get_repository( 'section' )->delete( $this->section_id );
		}
		parent::tearDown();
	}

	public function test_tree_saves_row_columns_and_fields(): void {
		$slug = DatabaseManager::unique_slug( 'section', 'phpunit-section' );
		$this->section_id = (int) DatabaseManager::get_repository( 'section' )->create(
			array(
				'slug'        => $slug,
				'type'        => 'section',
				'title'       => 'PHPUnit Section',
				'description' => '',
				'context'     => 'post',
				'screen'      => 'post',
				'priority'    => 'default',
				'sort_order'  => 0,
				'settings'    => array(),
				'is_active'   => 1,
			)
		);

		$tree = spider_boxes()->get( TreeService::class )->save_tree(
			$this->section_id,
			array(
				'nodes' => array(
					array(
						'kind'     => 'component',
						'type'     => 'row',
						'title'    => 'Hero row',
						'children' => array(
							array(
								'kind'   => 'component',
								'type'   => 'column',
								'title'  => 'Left',
								'width'  => '6/12',
								'fields' => array(
									array( 'kind' => 'field', 'type' => 'text', 'title' => 'Left title', 'slug' => 'left-title' ),
								),
							),
							array(
								'kind'   => 'component',
								'type'   => 'column',
								'title'  => 'Right',
								'fields' => array(
									array( 'kind' => 'field', 'type' => 'textarea', 'title' => 'Right copy', 'slug' => 'right-copy' ),
								),
							),
						),
					),
				),
			)
		);

		$this->assertIsArray( $tree );
		$this->assertCount( 1, $tree['components'] );
		$this->assertCount( 2, $tree['components'][0]['children'] );
		$this->assertSame( 'Left title', $tree['components'][0]['children'][0]['fields'][0]['title'] );
	}

	public function test_field_cannot_be_nested_directly_in_row(): void {
		$slug = DatabaseManager::unique_slug( 'section', 'phpunit-invalid' );
		$this->section_id = (int) DatabaseManager::get_repository( 'section' )->create(
			array(
				'slug'        => $slug,
				'type'        => 'section',
				'title'       => 'Invalid',
				'description' => '',
				'context'     => 'post',
				'screen'      => 'post',
				'priority'    => 'default',
				'sort_order'  => 0,
				'settings'    => array(),
				'is_active'   => 1,
			)
		);

		$result = spider_boxes()->get( TreeService::class )->save_tree(
			$this->section_id,
			array(
				'nodes' => array(
					array(
						'kind'   => 'component',
						'type'   => 'row',
						'title'  => 'Row',
						'fields' => array(
							array( 'kind' => 'field', 'type' => 'text', 'title' => 'Nope' ),
						),
					),
				),
			)
		);

		$this->assertTrue( is_wp_error( $result ) );
	}

	public function test_wp_meta_and_custom_table_storage_round_trip(): void {
		$post_id = wp_insert_post(
			array(
				'post_title'  => 'Spider Boxes PHPUnit',
				'post_status' => 'draft',
				'post_type'   => 'post',
			)
		);

		$wp = new WpMetaStorage();
		$this->assertTrue( $wp->set( $post_id, 'post', 'phpunit_meta', 'alpha' ) );
		$this->assertSame( 'alpha', $wp->get( $post_id, 'post', 'phpunit_meta' ) );

		$custom = new CustomTableStorage();
		$this->assertTrue( $custom->set( $post_id, 'post', 'phpunit_custom', array( 'a' => 1 ), 'default' ) );
		$this->assertSame( array( 'a' => 1 ), $custom->get( $post_id, 'post', 'phpunit_custom', 'default' ) );

		wp_delete_post( $post_id, true );
	}

	public function test_value_permission_requires_edit_capability(): void {
		$request = new WP_REST_Request( 'POST', '/spider-boxes/v1/field-value' );
		$request->set_param( 'object_type', 'post' );
		$request->set_param( 'object_id', 1 );

		wp_set_current_user( 0 );
		$this->assertFalse( PermissionMiddleware::can_edit_object( $request ) );

		$admins = get_users( array( 'role' => 'administrator', 'number' => 1 ) );
		$this->assertNotEmpty( $admins );
		wp_set_current_user( $admins[0]->ID );
		$this->assertTrue( PermissionMiddleware::can_manage() );
	}
}
