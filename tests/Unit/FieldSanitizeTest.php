<?php
/**
 * Field sanitization tests.
 *
 * @package SpiderBoxes\Tests
 */

declare(strict_types=1);

namespace SpiderBoxes\Tests\Unit;

use PHPUnit\Framework\TestCase;
use SpiderBoxes\Core\FieldFactory;

final class FieldSanitizeTest extends TestCase {

	private FieldFactory $factory;

	protected function setUp(): void {
		parent::setUp();
		$this->factory = spider_boxes()->get( FieldFactory::class );
	}

	public function test_text_field_strips_tags(): void {
		$field = $this->factory->make( 'headline', array( 'type' => 'text', 'title' => 'Headline' ) );
		$this->assertNotNull( $field );
		$this->assertSame( 'Hello', $field->sanitize( '<b>Hello</b>' ) );
	}

	public function test_select_rejects_unknown_option(): void {
		$field = $this->factory->make(
			'color',
			array(
				'type'    => 'select',
				'title'   => 'Color',
				'options' => array( 'red' => 'Red', 'blue' => 'Blue' ),
			)
		);
		$this->assertNotNull( $field );
		$this->assertSame( 'red', $field->sanitize( 'red' ) );
		$this->assertSame( '', $field->sanitize( 'green' ) );
	}

	public function test_checkbox_boolean_without_options(): void {
		$field = $this->factory->make( 'agree', array( 'type' => 'checkbox', 'title' => 'Agree', 'options' => array() ) );
		$this->assertNotNull( $field );
		$this->assertSame( '1', $field->sanitize( '1' ) );
		$this->assertSame( '0', $field->sanitize( '' ) );
	}

	public function test_required_text_fails_validation(): void {
		$field = $this->factory->make( 'name', array( 'type' => 'text', 'title' => 'Name', 'required' => true ) );
		$this->assertNotNull( $field );
		$this->assertTrue( is_wp_error( $field->validate( '' ) ) );
		$this->assertTrue( $field->validate( 'Ada' ) );
	}

	public function test_range_clamps_to_bounds(): void {
		$field = $this->factory->make( 'score', array( 'type' => 'range', 'title' => 'Score', 'min' => 0, 'max' => 10, 'step' => 1 ) );
		$this->assertNotNull( $field );
		$this->assertSame( 10.0, $field->sanitize( 99 ) );
	}

	public function test_datetime_type_id_is_datetime(): void {
		$field = $this->factory->make( 'when', array( 'type' => 'datetime', 'title' => 'When' ) );
		$this->assertNotNull( $field );
		$this->assertSame( 'datetime', $field->get_type() );
	}
}
