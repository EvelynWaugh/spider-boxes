<?php
/**
 * Field model tests.
 *
 * @package SpiderBoxes\Tests
 */

declare(strict_types=1);

namespace SpiderBoxes\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SpiderBoxes\Database\Models\Field;

final class FieldModelTest extends TestCase {

	public function test_from_database_keeps_identity_and_settings(): void {
		$field = Field::from_database(
			array(
				'id'          => 12,
				'slug'        => 'hero_title',
				'type'        => 'text',
				'name'        => 'hero_title',
				'title'       => 'Hero title',
				'description' => 'Shown above the fold',
				'context'     => 'post',
				'parent_type' => 'section',
				'parent_id'   => 3,
				'sort_order'  => 1,
				'value'       => '',
				'settings'    => array( 'placeholder' => 'Title' ),
				'is_active'   => 1,
				'created_at'  => '2026-01-01 00:00:00',
				'updated_at'  => '2026-01-01 00:00:00',
			)
		);

		$this->assertSame( 12, $field->get_attribute( 'id' ) );
		$this->assertSame( 'hero_title', $field->get_attribute( 'slug' ) );
		$config = $field->to_config();
		$this->assertSame( 'Title', $config['placeholder'] );
		$this->assertSame( 'Hero title', $config['title'] );
	}

	public function test_registry_field_cannot_save(): void {
		$field = Field::from_registry( 'contact_email', array( 'type' => 'text', 'title' => 'Email' ) );
		$this->assertTrue( $field->is_registry_field() );
		$this->assertFalse( $field->save() );
	}

	public function test_repeater_child_fields_are_hydrated(): void {
		$field = Field::from_registry(
			'items',
			array(
				'type'   => 'repeater',
				'title'  => 'Items',
				'fields' => array(
					array( 'type' => 'text', 'title' => 'Item title', 'slug' => 'item_title' ),
				),
			)
		);

		$children = $field->get_child_fields();
		$this->assertCount( 1, $children );
		$this->assertSame( 'Item title', $children->first()->get_attribute( 'title' ) );
	}
}
