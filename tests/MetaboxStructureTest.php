<?php
/**
 * Metabox Structure Unit Tests
 *
 * Tests creating a complete metabox structure with Sections, Components, and Fields
 *
 * @package SpiderBoxes\Tests
 */

namespace SpiderBoxes\Tests;

use PHPUnit\Framework\TestCase;
use SpiderBoxes\Database\Models\Section;
use SpiderBoxes\Database\Models\Component;
use SpiderBoxes\Database\Models\Field;
use SpiderBoxes\Core\FieldRegistry;
use SpiderBoxes\Core\ComponentRegistry;
use SpiderBoxes\Core\SectionRegistry;
use SpiderBoxes\Database\Repositories\FieldRepository;
use SpiderBoxes\Database\Repositories\ComponentRepository;
use SpiderBoxes\Database\Repositories\SectionRepository;

/**
 * Metabox Structure Test Class
 *
 * Tests the dual-source system:
 * 1. PHP Registry approach (developer-created, no database)
 * 2. Database approach (admin visual builder, persists to DB)
 */
class MetaboxStructureTest extends TestCase {

	/**
	 * Field Registry
	 *
	 * @var FieldRegistry
	 */
	protected $field_registry;

	/**
	 * Component Registry
	 *
	 * @var ComponentRegistry
	 */
	protected $component_registry;

	/**
	 * Section Registry
	 *
	 * @var SectionRegistry
	 */
	protected $section_registry;

	/**
	 * Set up test environment
	 */
	public function setUp(): void {
		parent::setUp();

		// Initialize registries for PHP-based approach
		$field_repo               = new FieldRepository();
		$this->field_registry     = new FieldRegistry( $field_repo );
		$this->component_registry = new ComponentRegistry();
		$this->section_registry   = new SectionRegistry();
	}

	/**
	 * Test creating post metabox structure via PHP Registry (Approach 1)
	 * This approach doesn't touch the database - fields exist only in PHP memory
	 */
	public function test_create_post_metabox_via_php_registry() {
		// Register Section via PHP
		$result = $this->section_registry->register_section(
			'post_details_section',
			array(
				'type'        => 'section',
				'title'       => 'Post Details',
				'description' => 'Additional post information',
				'context'     => 'post',
				'screen'      => 'post',
				'priority'    => 10,
			)
		);

		$this->assertTrue( $result );

		// Verify section exists in registry
		$section = $this->section_registry->get_section( 'post_details_section' );
		$this->assertNotNull( $section );
		$this->assertEquals( 'Post Details', $section['title'] );
		$this->assertEquals( 'post', $section['context'] );

		echo "\n✓ PHP Registry: Section 'Post Details' registered successfully\n";
	}

	/**
	 * Test creating post metabox structure via Database Models (Approach 2)
	 * This approach persists to database - created by admin visual builder
	 */
	public function test_create_post_metabox_via_database() {
		// Create a Section using Database Model
		$section = new Section(
			array(
				'type'        => 'metabox',
				'title'       => 'Post Details',
				'description' => 'Additional post information',
				'context'     => 'post',
				'screen'      => 'post',
				'settings'    => array(
					'priority' => 'high',
					'position' => 'side',
				),
			)
		);

		// Validate section.
		$this->assertTrue( $section->is_valid() );
		$this->assertEquals( 'Post Details', $section->get_attribute( 'title' ) );
		$this->assertEquals( 'metabox', $section->get_attribute( 'type' ) );
		$this->assertEquals( 'post', $section->get_attribute( 'context' ) );

		// Test section serialization
		$section_data = $section->to_array();
		$this->assertIsArray( $section_data );
		$this->assertArrayHasKey( 'title', $section_data );
		$this->assertArrayHasKey( 'settings', $section_data );

		echo "\n✓ Database: Section 'Post Details' created successfully (ready to save to DB)\n";
	}

	/**
	 * Test creating components via PHP Registry
	 */
	public function test_create_components_via_php_registry() {
		// Register Tabs component via PHP
		$result = $this->component_registry->register_component(
			'post_tabs',
			array(
				'type'        => 'tabs',
				'parent'      => 'post_details_section',
				'title'       => 'Post Information Tabs',
				'description' => 'Organized post metadata',
				'context'     => 'post',
			)
		);

		$this->assertTrue( $result );

		// Verify component exists
		$component = $this->component_registry->get_component( 'post_tabs' );
		$this->assertNotNull( $component );
		$this->assertEquals( 'tabs', $component['type'] );

		// Register Accordion component
		$result = $this->component_registry->register_component(
			'collapsible_options',
			array(
				'type'    => 'accordion',
				'parent'  => 'post_details_section',
				'title'   => 'Collapsible Options',
				'context' => 'post',
			)
		);

		$this->assertTrue( $result );

		echo "\n✓ PHP Registry: Components registered successfully\n";
		echo "  - Tabs Component: Post Information Tabs\n";
		echo "  - Accordion Component: Collapsible Options\n";
	}

	/**
	 * Test creating components via Database Models
	 */
	public function test_create_components_via_database() {
		// Create a Tabs component
		$tabs_component = new Component(
			array(
				'type'        => 'tabs',
				'title'       => 'Post Information Tabs',
				'description' => 'Organized post metadata',
				'context'     => 'post',
				'settings'    => array(
					'parent' => 'post_details_section',
					'tabs'   => array(
						array(
							'id'    => 'general',
							'label' => 'General',
							'icon'  => 'general-icon',
						),
						array(
							'id'    => 'seo',
							'label' => 'SEO',
							'icon'  => 'seo-icon',
						),
						array(
							'id'    => 'advanced',
							'label' => 'Advanced',
							'icon'  => 'advanced-icon',
						),
					),
				),
			)
		);

		// Validate component
		$this->assertTrue( $tabs_component->is_valid() );
		$this->assertEquals( 'tabs', $tabs_component->get_attribute( 'type' ) );
		$this->assertEquals( 'Post Information Tabs', $tabs_component->get_attribute( 'title' ) );

		// Create an Accordion component
		$accordion_component = new Component(
			array(
				'type'        => 'accordion',
				'title'       => 'Collapsible Options',
				'description' => 'Additional settings',
				'context'     => 'post',
				'settings'    => array(
					'parent'   => 'post_details_section',
					'multiple' => false,
				),
			)
		);

		$this->assertTrue( $accordion_component->is_valid() );
		$this->assertEquals( 'accordion', $accordion_component->get_attribute( 'type' ) );

		echo "\n✓ Database: Components created successfully (ready to save to DB)\n";
		echo "  - Tabs Component: Post Information Tabs\n";
		echo "  - Accordion Component: Collapsible Options\n";
	}

	/**
	 * Test creating fields via PHP Registry
	 */
	public function test_create_fields_via_php_registry() {
		// Register fields via PHP - they exist only in memory
		$result = $this->field_registry->register_field(
			'post_subtitle',
			array(
				'type'        => 'text',
				'parent'      => 'general_tab',
				'title'       => 'Subtitle',
				'description' => 'Enter a subtitle for this post',
				'context'     => 'post',
				'value'       => '',
			)
		);

		$this->assertTrue( $result );

		// Register textarea field
		$result = $this->field_registry->register_field(
			'custom_excerpt',
			array(
				'type'        => 'textarea',
				'parent'      => 'general_tab',
				'title'       => 'Custom Excerpt',
				'description' => 'Override the default excerpt',
				'context'     => 'post',
			)
		);

		$this->assertTrue( $result );

		// Register select field
		$result = $this->field_registry->register_field(
			'featured_category',
			array(
				'type'    => 'select',
				'parent'  => 'general_tab',
				'title'   => 'Featured Category',
				'context' => 'post',
				'options' => array(
					'news'      => 'News',
					'tutorials' => 'Tutorials',
				),
			)
		);

		$this->assertTrue( $result );

		// Verify fields exist in registry
		$field = $this->field_registry->get_field( 'post_subtitle' );
		$this->assertNotNull( $field );
		$this->assertEquals( 'text', $field['type'] );

		echo "\n✓ PHP Registry: Fields registered successfully\n";
		echo "  - Text Field: Subtitle\n";
		echo "  - Textarea Field: Custom Excerpt\n";
		echo "  - Select Field: Featured Category\n";
	}

	/**
	 * Test creating fields via Database Models
	 */
	public function test_create_fields_via_database() {
		// Create a Text field
		$title_field = new Field(
			array(
				'type'        => 'text',
				'parent'      => 'general_tab',
				'title'       => 'Subtitle',
				'description' => 'Enter a subtitle for this post',
				'context'     => 'post',
				'value'       => '',
				'settings'    => array(
					'placeholder' => 'Enter subtitle...',
					'required'    => false,
					'maxlength'   => 100,
				),
			)
		);

		$this->assertTrue( $title_field->is_valid() );
		$this->assertEquals( 'text', $title_field->get_attribute( 'type' ) );
		$this->assertEquals( 'Subtitle', $title_field->get_attribute( 'title' ) );

		// Create a Textarea field
		$excerpt_field = new Field(
			array(
				'type'        => 'textarea',
				'parent'      => 'general_tab',
				'title'       => 'Custom Excerpt',
				'description' => 'Override the default excerpt',
				'context'     => 'post',
				'value'       => '',
				'settings'    => array(
					'rows'        => 5,
					'placeholder' => 'Enter custom excerpt...',
				),
			)
		);

		$this->assertTrue( $excerpt_field->is_valid() );
		$this->assertEquals( 'textarea', $excerpt_field->get_attribute( 'type' ) );

		// Create a Select field
		$category_field = new Field(
			array(
				'type'        => 'select',
				'parent'      => 'general_tab',
				'title'       => 'Featured Category',
				'description' => 'Select a featured category',
				'context'     => 'post',
				'value'       => '',
				'settings'    => array(
					'options'  => array(
						'news'       => 'News',
						'tutorials'  => 'Tutorials',
						'reviews'    => 'Reviews',
						'interviews' => 'Interviews',
					),
					'multiple' => false,
				),
			)
		);

		$this->assertTrue( $category_field->is_valid() );
		$this->assertArrayHasKey( 'options', $category_field->get_attribute( 'settings' ) );

		// Create a Media field
		$featured_image_field = new Field(
			array(
				'type'        => 'media',
				'parent'      => 'general_tab',
				'title'       => 'Secondary Image',
				'description' => 'Upload a secondary featured image',
				'context'     => 'post',
				'value'       => '',
				'settings'    => array(
					'media_type'  => 'image',
					'button_text' => 'Upload Image',
				),
			)
		);

		$this->assertTrue( $featured_image_field->is_valid() );
		$this->assertEquals( 'media', $featured_image_field->get_attribute( 'type' ) );

		// Create a Switcher field
		$featured_field = new Field(
			array(
				'type'        => 'switcher',
				'parent'      => 'advanced_tab',
				'title'       => 'Featured Post',
				'description' => 'Mark this post as featured',
				'context'     => 'post',
				'value'       => false,
				'settings'    => array(
					'label_on'  => 'Featured',
					'label_off' => 'Normal',
				),
			)
		);

		$this->assertTrue( $featured_field->is_valid() );
		$this->assertEquals( 'switcher', $featured_field->get_attribute( 'type' ) );

		// Create a Date field
		$publish_date_field = new Field(
			array(
				'type'        => 'datetime',
				'parent'      => 'advanced_tab',
				'title'       => 'Custom Publish Date',
				'description' => 'Set a custom publish date',
				'context'     => 'post',
				'value'       => '',
				'settings'    => array(
					'format'      => 'Y-m-d H:i:s',
					'enable_time' => true,
				),
			)
		);

		$this->assertTrue( $publish_date_field->is_valid() );
		$this->assertEquals( 'datetime', $publish_date_field->get_attribute( 'type' ) );

		echo "\n✓ Fields created successfully\n";
		echo "  - Text Field: Subtitle\n";
		echo "  - Textarea Field: Custom Excerpt\n";
		echo "  - Select Field: Featured Category\n";
		echo "  - Media Field: Secondary Image\n";
		echo "  - Switcher Field: Featured Post\n";
		echo "  - DateTime Field: Custom Publish Date\n";
	}

	/**
	 * Test creating a complete nested structure via PHP Registry
	 */
	public function test_create_complete_nested_structure_via_php() {
		// Register Section
		$this->section_registry->register_section(
			'post_marketing',
			array(
				'type'        => 'section',
				'title'       => 'Post Marketing',
				'description' => 'Marketing and SEO settings',
				'context'     => 'post',
				'screen'      => 'post',
			)
		);

		// Register Row Component (layout)
		$this->component_registry->register_component(
			'seo_row',
			array(
				'type'   => 'row',
				'parent' => 'post_marketing',
				'title'  => 'SEO Row',
			)
		);

		// Register Column Components
		$this->component_registry->register_component(
			'col_1',
			array(
				'type'   => 'column',
				'parent' => 'seo_row',
				'title'  => 'Column 1',
			)
		);

		$this->component_registry->register_component(
			'col_2',
			array(
				'type'   => 'column',
				'parent' => 'seo_row',
				'title'  => 'Column 2',
			)
		);

		// Register Fields in columns
		$this->field_registry->register_field(
			'meta_title',
			array(
				'type'    => 'text',
				'parent'  => 'col_1',
				'title'   => 'Meta Title',
				'context' => 'post',
			)
		);

		$this->field_registry->register_field(
			'meta_description',
			array(
				'type'    => 'textarea',
				'parent'  => 'col_2',
				'title'   => 'Meta Description',
				'context' => 'post',
			)
		);

		// Verify the structure
		$section = $this->section_registry->get_section( 'post_marketing' );
		$this->assertNotNull( $section );

		$row = $this->component_registry->get_component( 'seo_row' );
		$this->assertNotNull( $row );

		$field = $this->field_registry->get_field( 'meta_title' );
		$this->assertNotNull( $field );

		echo "\n✓ PHP Registry: Complete nested structure created successfully\n";
		echo "  Section: Post Marketing\n";
		echo "    └─ Row Component: SEO Row\n";
		echo "        ├─ Column 1 → Field: Meta Title\n";
		echo "        └─ Column 2 → Field: Meta Description\n";
	}

	/**
	 * Test creating a complete nested structure via Database
	 */
	public function test_create_complete_nested_structure_via_database() {
		// Create Section
		$section = new Section(
			array(
				'type'        => 'metabox',
				'title'       => 'Post Marketing',
				'description' => 'Marketing and SEO settings',
				'context'     => 'post',
				'screen'      => 'post',
				'settings'    => array(
					'priority' => 'default',
				),
			)
		);

		$this->assertTrue( $section->is_valid() );

		// Create Row Component (layout)
		$row_component = new Component(
			array(
				'type'        => 'row',
				'title'       => 'SEO Row',
				'description' => 'Two-column layout for SEO',
				'context'     => 'post',
				'settings'    => array(
					'parent'  => 'post_marketing_section',
					'columns' => 2,
				),
			)
		);

		$this->assertTrue( $row_component->is_valid() );

		// Create Column Components
		$col1_component = new Component(
			array(
				'type'        => 'column',
				'title'       => 'Column 1',
				'description' => 'Left column',
				'context'     => 'post',
				'settings'    => array(
					'parent' => 'seo_row',
					'width'  => '50%',
				),
			)
		);

		$col2_component = new Component(
			array(
				'type'        => 'column',
				'title'       => 'Column 2',
				'description' => 'Right column',
				'context'     => 'post',
				'settings'    => array(
					'parent' => 'seo_row',
					'width'  => '50%',
				),
			)
		);

		$this->assertTrue( $col1_component->is_valid() );
		$this->assertTrue( $col2_component->is_valid() );

		// Create Fields in columns
		$meta_title_field = new Field(
			array(
				'type'        => 'text',
				'parent'      => 'column_1',
				'title'       => 'Meta Title',
				'description' => 'SEO meta title',
				'context'     => 'post',
				'value'       => '',
				'settings'    => array(
					'placeholder' => 'Enter SEO title...',
					'maxlength'   => 60,
				),
			)
		);

		$meta_description_field = new Field(
			array(
				'type'        => 'textarea',
				'parent'      => 'column_2',
				'title'       => 'Meta Description',
				'description' => 'SEO meta description',
				'context'     => 'post',
				'value'       => '',
				'settings'    => array(
					'rows'        => 3,
					'placeholder' => 'Enter SEO description...',
					'maxlength'   => 160,
				),
			)
		);

		$this->assertTrue( $meta_title_field->is_valid() );
		$this->assertTrue( $meta_description_field->is_valid() );

		// Create a Repeater field for keywords
		$keywords_field = new Field(
			array(
				'type'        => 'repeater',
				'parent'      => 'post_marketing_section',
				'title'       => 'Keywords',
				'description' => 'Add focus keywords',
				'context'     => 'post',
				'value'       => array(),
				'settings'    => array(
					'fields' => array(
						array(
							'type'        => 'text',
							'name'        => 'keyword',
							'title'       => 'Keyword',
							'placeholder' => 'Enter keyword...',
						),
						array(
							'type'    => 'select',
							'name'    => 'priority',
							'title'   => 'Priority',
							'options' => array(
								'high'   => 'High',
								'medium' => 'Medium',
								'low'    => 'Low',
							),
						),
					),
					'min'    => 0,
					'max'    => 5,
				),
			)
		);

		$this->assertTrue( $keywords_field->is_valid() );
		$this->assertEquals( 'repeater', $keywords_field->get_attribute( 'type' ) );
		$this->assertArrayHasKey( 'fields', $keywords_field->get_attribute( 'settings' ) );

		echo "\n✓ Complete nested structure created successfully\n";
		echo "  Section: Post Marketing\n";
		echo "    └─ Row Component: SEO Row\n";
		echo "        ├─ Column 1\n";
		echo "        │   └─ Field: Meta Title\n";
		echo "        └─ Column 2\n";
		echo "            └─ Field: Meta Description\n";
		echo "    └─ Repeater Field: Keywords\n";
	}

	/**
	 * Test field value manipulation (Database Models)
	 */
	public function test_field_value_manipulation() {
		// Test with Database Model
		$field = new Field(
			array(
				'type'        => 'text',
				'parent'      => 'test_parent',
				'title'       => 'Test Field',
				'description' => 'Test description',
				'context'     => 'post',
			)
		);

		// Test fill method (sets all attributes at once)
		$field->fill(
			array(
				'title'       => 'Updated Title',
				'description' => 'Updated description',
			)
		);
		$this->assertEquals( 'Updated Title', $field->get_attribute( 'title' ) );
		$this->assertEquals( 'Updated description', $field->get_attribute( 'description' ) );

		// Test dirty checking
		$this->assertTrue( $field->is_dirty( 'title' ) );

		// Test to_array method
		$data = $field->to_array();
		$this->assertIsArray( $data );
		$this->assertEquals( 'Updated Title', $data['title'] );

		echo "\n✓ Field value manipulation works correctly\n";
	}

	/**
	 * Test model serialization for database storage
	 */
	public function test_model_serialization() {
		// Create a field with array settings
		$field = new Field(
			array(
				'type'        => 'select',
				'parent'      => 'test_parent',
				'title'       => 'Test Select',
				'description' => 'Test description',
				'context'     => 'post',
				'value'       => 'option1',
				'settings'    => array(
					'options'  => array(
						'option1' => 'Option 1',
						'option2' => 'Option 2',
						'option3' => 'Option 3',
					),
					'multiple' => false,
				),
			)
		);

		// Convert to array format (ready for JSON or database)
		$array_data = $field->to_array();
		$this->assertIsArray( $array_data );
		$this->assertArrayHasKey( 'type', $array_data );
		$this->assertArrayHasKey( 'title', $array_data );
		$this->assertArrayHasKey( 'settings', $array_data );
		$this->assertIsArray( $array_data['settings'] );
		$this->assertArrayHasKey( 'options', $array_data['settings'] );

		echo "\n✓ Model serialization works correctly\n";
	}

	/**
	 * Test validation rules
	 */
	public function test_validation_rules() {
		// Test valid field
		$valid_field = new Field(
			array(
				'type'        => 'text',
				'parent'      => 'test_parent',
				'title'       => 'Valid Field',
				'description' => 'This is valid',
				'context'     => 'post',
			)
		);

		$this->assertTrue( $valid_field->is_valid() );

		// Test field attribute access
		$this->assertEquals( 'text', $valid_field->get_attribute( 'type' ) );
		$this->assertEquals( 'Valid Field', $valid_field->get_attribute( 'title' ) );
		$this->assertEquals( 'test_parent', $valid_field->get_attribute( 'parent' ) );

		echo "\n✓ Validation rules working correctly\n";
		echo "  - Valid field passes validation\n";
		echo "  - Field attributes are accessible\n";
	}

	/**
	 * Test creating a complete WooCommerce product metabox
	 */
	public function test_create_woocommerce_product_metabox() {
		// Create Section for Product Options
		$section = new Section(
			array(
				'type'        => 'metabox',
				'title'       => 'Custom Product Options',
				'description' => 'Additional product settings',
				'context'     => 'product',
				'screen'      => 'product',
				'settings'    => array(
					'priority' => 'high',
				),
			)
		);

		$this->assertTrue( $section->is_valid() );

		// Create Tabs Component
		$tabs = new Component(
			array(
				'type'        => 'tabs',
				'title'       => 'Product Settings',
				'description' => 'Organized product options',
				'context'     => 'product',
				'settings'    => array(
					'parent' => 'custom_product_options',
					'tabs'   => array(
						array(
							'id'    => 'specs',
							'label' => 'Specifications',
						),
						array(
							'id'    => 'shipping',
							'label' => 'Shipping',
						),
						array(
							'id'    => 'badges',
							'label' => 'Badges',
						),
					),
				),
			)
		);

		$this->assertTrue( $tabs->is_valid() );

		// Create Fields
		$weight_field = new Field(
			array(
				'type'        => 'text',
				'parent'      => 'specs_tab',
				'title'       => 'Package Weight',
				'description' => 'Total package weight',
				'context'     => 'product',
				'value'       => '',
				'settings'    => array(
					'placeholder' => '0.0',
					'suffix'      => 'kg',
				),
			)
		);

		$badge_field = new Field(
			array(
				'type'        => 'select',
				'parent'      => 'badges_tab',
				'title'       => 'Product Badge',
				'description' => 'Display badge on product',
				'context'     => 'product',
				'value'       => '',
				'settings'    => array(
					'options' => array(
						'new'        => 'New Arrival',
						'sale'       => 'On Sale',
						'bestseller' => 'Bestseller',
						'limited'    => 'Limited Edition',
					),
				),
			)
		);

		$this->assertTrue( $weight_field->is_valid() );
		$this->assertTrue( $badge_field->is_valid() );

		echo "\n✓ WooCommerce product metabox created successfully\n";
		echo "  Section: Custom Product Options\n";
		echo "    └─ Tabs: Product Settings\n";
		echo "        ├─ Specifications Tab\n";
		echo "        │   └─ Field: Package Weight\n";
		echo "        └─ Badges Tab\n";
		echo "            └─ Field: Product Badge\n";
	}
}
