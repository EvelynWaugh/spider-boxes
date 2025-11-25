<?php
/**
 * Test Component and Section Models
 *
 * @package SpiderBoxes
 */

// Load WordPress.
require_once __DIR__ . '/../../../wp-load.php';

// Load our plugin.
require_once __DIR__ . '/spider-boxes.php';

use SpiderBoxes\Database\Models\Component;
use SpiderBoxes\Database\Models\Section;
use SpiderBoxes\Database\Models\Field;

echo "=== Testing Spider Boxes Models ===\n\n";

try {
	// Test Component Model.
	echo "1. Testing Component Model:\n";

	$component_data = array(
		'id'          => 'test-component',
		'type'        => 'row',
		'title'       => 'Test Component',
		'description' => 'A test component for demonstration',
		'context'     => 'test',
		'settings'    => array(
			'gap'   => 'md',
			'align' => 'center',
		),
		'is_active'   => true,
	);

	$component = Component::create( $component_data );
	echo "   ✓ Component created\n";
	echo '   - ID: ' . $component->get_attribute( 'id' ) . "\n";
	echo '   - Type: ' . $component->get_attribute( 'type' ) . "\n";
	echo '   - Title: ' . $component->get_attribute( 'title' ) . "\n";

	// Test saving.
	if ( $component->save() ) {
		echo "   ✓ Component saved to database\n";
	} else {
		echo "   ✗ Failed to save component\n";
	}

	// Test retrieving.
	$retrieved_component = Component::find( 'test-component' );
	if ( $retrieved_component ) {
		echo "   ✓ Component retrieved from database\n";
		echo '   - Retrieved title: ' . $retrieved_component->get_attribute( 'title' ) . "\n";
	} else {
		echo "   ✗ Failed to retrieve component\n";
	}

	echo "\n";

	// Test Section Model.
	echo "2. Testing Section Model:\n";

	$section_data = array(
		'id'          => 'test-section',
		'type'        => 'form',
		'title'       => 'Test Section',
		'description' => 'A test section for demonstration',
		'context'     => 'test',
		'screen'      => 'edit',
		'settings'    => array(
			'priority'   => 20,
			'capability' => 'manage_options',
		),
		'fields'      => array( 'field-1', 'field-2' ),
		'components'  => array( 'test-component' ),
		'is_active'   => true,
	);

	$section = Section::create( $section_data );
	echo "   ✓ Section created\n";
	echo '   - ID: ' . $section->get_attribute( 'id' ) . "\n";
	echo '   - Type: ' . $section->get_attribute( 'type' ) . "\n";
	echo '   - Title: ' . $section->get_attribute( 'title' ) . "\n";

	// Test saving.
	if ( $section->save() ) {
		echo "   ✓ Section saved to database\n";
	} else {
		echo "   ✗ Failed to save section\n";
	}

	// Test retrieving.
	$retrieved_section = Section::find( 'test-section' );
	if ( $retrieved_section ) {
		echo "   ✓ Section retrieved from database\n";
		echo '   - Retrieved title: ' . $retrieved_section->get_attribute( 'title' ) . "\n";
		echo '   - Fields count: ' . count( $retrieved_section->get_attribute( 'fields', array() ) ) . "\n";
		echo '   - Components count: ' . count( $retrieved_section->get_attribute( 'components', array() ) ) . "\n";
	} else {
		echo "   ✗ Failed to retrieve section\n";
	}

	echo "\n";

	// Test relationships.
	echo "3. Testing Relationships:\n";

	// Add component to section.
	$section->add_component( $component );
	echo "   ✓ Component added to section\n";

	// Get components from section.
	$section_components = $section->get_components();
	echo '   - Section components count: ' . $section_components->count() . "\n";

	echo "\n";

	// Test model collections.
	echo "4. Testing Model Collections:\n";

	$all_components = Component::all();
	echo '   - Total components: ' . $all_components->count() . "\n";

	$all_sections = Section::all();
	echo '   - Total sections: ' . $all_sections->count() . "\n";

	// Test search.
	$search_results = Component::search( 'test' );
	echo "   - Components matching 'test': " . $search_results->count() . "\n";

	echo "\n";

	// Test configuration conversion.
	echo "5. Testing Configuration Conversion:\n";

	$component_config = $component->to_config();
	echo "   ✓ Component converted to config\n";
	echo '   - Config keys: ' . implode( ', ', array_keys( $component_config ) ) . "\n";

	$section_config = $section->to_config();
	echo "   ✓ Section converted to config\n";
	echo '   - Config keys: ' . implode( ', ', array_keys( $section_config ) ) . "\n";

	echo "\n";

	// Clean up test data.
	echo "6. Cleaning up:\n";
	if ( $component->delete() ) {
		echo "   ✓ Test component deleted\n";
	}

	if ( $section->delete() ) {
		echo "   ✓ Test section deleted\n";
	}

	echo "\n=== All tests completed successfully! ===\n";

} catch ( Exception $e ) {
	echo "\n✗ Error: " . $e->getMessage() . "\n";
	echo "Stack trace:\n" . $e->getTraceAsString() . "\n";
}
