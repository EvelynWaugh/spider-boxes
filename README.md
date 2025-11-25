# Spider Boxes - WordPress Metabox Framework

A powerful WordPress plugin framework for creating custom metaboxes with a dual-source architecture, supporting both PHP Registry (developer-friendly) and Database Models (admin visual builder) approaches.

## 📋 Table of Contents

- [Overview](#overview)
- [Core Concepts](#core-concepts)
- [Architecture](#architecture)
- [PHP Registry Approach](#php-registry-approach)
- [Database Model Approach](#database-model-approach)
- [React Integration](#react-integration)
- [Example Implementation](#example-implementation)
- [API Reference](#api-reference)
- [Testing](#testing)

---

## 🎯 Overview

Spider Boxes provides a comprehensive framework for creating metaboxes in WordPress with:

- **Universal Metabox Renderer**: One React component renders ANY metabox structure
- **Dual-Source System**: Create metaboxes via PHP code (Registry) or store them in the database (Models)
- **Component-Based Architecture**: Sections → Components → Fields hierarchy
- **Zero React Coding**: Just register structure in PHP, React handles rendering automatically
- **React Integration**: Dynamic form rendering with TanStack Form and TanStack Query
- **Meta Save System**: Automatically saves to post_meta, comment_meta, or term_meta
- **Extensibility**: Hooks and filters throughout for maximum flexibility
- **Type Safety**: Full TypeScript support for React components
- **WooCommerce Integration**: Built-in support for product reviews management

---

## 💡 Core Concepts

### Hierarchy

```
Section (Metabox Container)
  └─ Component (Tabs, Accordion, Row, Column, Pane)
      └─ Field (Text, Textarea, Select, Media, etc.)
```

### Dual-Source System

**PHP Registry Approach (Approach 1)**
- Fields exist only in PHP memory
- Created programmatically by developers
- No database storage
- Perfect for plugin/theme developers
- Fast and lightweight

**Database Model Approach (Approach 2)**
- Fields stored in custom database tables
- Created by admin via visual builder
- Persistent storage with validation
- Perfect for end-users and dynamic content
- Includes validation, serialization, and timestamps

---

## 🏗️ Architecture

### Directory Structure

```
includes/
├── Admin/
│   ├── AdminPages.php          # Admin menu and pages
│   └── ExampleMetabox.php      # Example metabox demonstration
├── API/
│   ├── RestRoutes.php          # REST API route manager
│   └── Controllers/
│       ├── MetaboxController.php         # Universal metabox API (handles ALL sections)
│       └── ReviewController.php          # Reviews API
├── Core/
│   ├── FieldRegistry.php       # PHP Registry for fields
│   ├── ComponentRegistry.php   # PHP Registry for components
│   ├── SectionRegistry.php     # PHP Registry for sections
│   ├── ComponentFactory.php    # Component creation factory
│   └── FieldConfigGenerator.php # Field configuration generator
├── Database/
│   ├── DatabaseManager.php     # Database schema management
│   ├── Models/
│   │   ├── Field.php           # Field model with validation
│   │   ├── Component.php       # Component model
│   │   └── Section.php         # Section model
│   └── Repositories/
│       ├── FieldRepository.php
│       ├── ComponentRepository.php
│       └── SectionRepository.php
└── Fields/
    ├── BaseField.php           # Base field class
    ├── TextField.php
    ├── TextareaField.php
    ├── SelectField.php
    ├── MediaField.php
    └── ... (more field types)

src/
├── components/
│   ├── MetaboxApp.tsx          # Universal metabox renderer (handles ALL sections)
│   ├── DynamicFieldRenderer.tsx # Universal field renderer
│   ├── ReviewsApp.tsx          # Reviews management
│   └── AddReviewDialog.tsx     # Add review form
└── hooks/
    └── useAPI.ts               # API hook for REST calls
```

---

## 🔧 PHP Registry Approach

### 1. Register a Section

```php
use SpiderBoxes\Core\SectionRegistry;

$section_registry = spider_boxes()->get_container()->get( SectionRegistry::class );

$section_registry->register_section(
    'my_custom_section',
    array(
        'type'        => 'section',
        'title'       => 'My Custom Section',
        'description' => 'Additional post information',
        'context'     => 'post',
        'screen'      => 'post',
        'priority'    => 10,
    )
);
```

### 2. Register Components

```php
use SpiderBoxes\Core\ComponentRegistry;

$component_registry = spider_boxes()->get_container()->get( ComponentRegistry::class );

// Tabs Component
$component_registry->register_component(
    'my_tabs',
    array(
        'type'        => 'tabs',
        'parent'      => 'my_custom_section',
        'title'       => 'Information Tabs',
        'description' => 'Organized metadata',
        'context'     => 'post',
        'tabs'        => array(
            array(
                'id'    => 'general',
                'label' => 'General',
                'icon'  => 'dashicons-admin-generic',
            ),
            array(
                'id'    => 'advanced',
                'label' => 'Advanced',
                'icon'  => 'dashicons-admin-settings',
            ),
        ),
    )
);

// Row Component (Layout)
$component_registry->register_component(
    'my_row',
    array(
        'type'    => 'row',
        'parent'  => 'general_tab',
        'title'   => 'Layout Row',
        'context' => 'post',
    )
);

// Column Components
$component_registry->register_component(
    'col_1',
    array(
        'type'    => 'column',
        'parent'  => 'my_row',
        'title'   => 'Column 1',
        'context' => 'post',
        'width'   => '50%',
    )
);

// Accordion Component
$component_registry->register_component(
    'my_accordion',
    array(
        'type'        => 'accordion',
        'parent'      => 'advanced_tab',
        'title'       => 'Collapsible Options',
        'description' => 'Additional settings',
        'context'     => 'post',
    )
);
```

### 3. Register Fields

```php
use SpiderBoxes\Core\FieldRegistry;

$field_registry = spider_boxes()->get_container()->get( FieldRegistry::class );

// Text Field
$field_registry->register_field(
    'custom_subtitle',
    array(
        'type'        => 'text',
        'parent'      => 'col_1',
        'title'       => 'Subtitle',
        'description' => 'Enter a subtitle',
        'context'     => 'post',
        'placeholder' => 'Enter subtitle...',
        'required'    => false,
        'default'     => '',
    )
);

// Textarea Field
$field_registry->register_field(
    'custom_description',
    array(
        'type'        => 'textarea',
        'parent'      => 'col_1',
        'title'       => 'Description',
        'description' => 'Enter description',
        'context'     => 'post',
        'rows'        => 4,
        'default'     => '',
    )
);

// Select Field
$field_registry->register_field(
    'custom_category',
    array(
        'type'        => 'select',
        'parent'      => 'col_1',
        'title'       => 'Category',
        'description' => 'Select a category',
        'context'     => 'post',
        'options'     => array(
            'news'       => 'News',
            'tutorials'  => 'Tutorials',
            'reviews'    => 'Reviews',
        ),
        'default'     => '',
    )
);

// Media Field
$field_registry->register_field(
    'featured_image',
    array(
        'type'        => 'media',
        'parent'      => 'general_tab',
        'title'       => 'Featured Image',
        'description' => 'Upload an image',
        'context'     => 'post',
        'media_type'  => 'image',
        'button_text' => 'Select Image',
        'default'     => '',
    )
);

// Switcher Field
$field_registry->register_field(
    'is_featured',
    array(
        'type'        => 'switcher',
        'parent'      => 'advanced_tab',
        'title'       => 'Featured Post',
        'description' => 'Mark as featured',
        'context'     => 'post',
        'label_on'    => 'Featured',
        'label_off'   => 'Normal',
        'default'     => false,
    )
);

// Repeater Field
$field_registry->register_field(
    'keywords',
    array(
        'type'        => 'repeater',
        'parent'      => 'general_tab',
        'title'       => 'Keywords',
        'description' => 'Add keywords',
        'context'     => 'post',
        'fields'      => array(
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
                'default' => 'medium',
            ),
        ),
        'min'         => 0,
        'max'         => 5,
        'default'     => array(),
    )
);
```

### 4. Retrieve Fields

```php
// Get a single field
$field = $field_registry->get_field( 'custom_subtitle' );

// Get all fields
$all_fields = $field_registry->get_all_fields();

// Get fields by context
$post_fields = $field_registry->get_fields()->filter(
    function ( $field ) {
        return isset( $field['context'] ) && $field['context'] === 'post';
    }
);
```

### 5. Save/Load Field Values

```php
// Save on post save
add_action( 'save_post', function( $post_id, $post ) {
    if ( ! isset( $_POST['spider_boxes_nonce'] ) ) {
        return;
    }
    
    // Sanitize and save
    $subtitle = sanitize_text_field( $_POST['spider_boxes_custom_subtitle'] ?? '' );
    update_post_meta( $post_id, 'spider_boxes_custom_subtitle', $subtitle );
}, 10, 2 );

// Load field value
$subtitle = get_post_meta( $post_id, 'spider_boxes_custom_subtitle', true );
```

---

## 💾 Database Model Approach

### 1. Create a Section

```php
use SpiderBoxes\Database\Models\Section;

$section = new Section(
    array(
        'type'        => 'metabox',
        'title'       => 'My Custom Section',
        'description' => 'Additional information',
        'context'     => 'post',
        'screen'      => 'post',
        'settings'    => array(
            'priority' => 'high',
            'position' => 'side',
        ),
    )
);

// Validate
if ( $section->is_valid() ) {
    $section->save(); // Persist to database
}
```

### 2. Create Components

```php
use SpiderBoxes\Database\Models\Component;

$tabs_component = new Component(
    array(
        'type'        => 'tabs',
        'title'       => 'Information Tabs',
        'description' => 'Organized metadata',
        'context'     => 'post',
        'settings'    => array(
            'parent' => 'my_custom_section',
            'tabs'   => array(
                array(
                    'id'    => 'general',
                    'label' => 'General',
                    'icon'  => 'general-icon',
                ),
            ),
        ),
    )
);

if ( $tabs_component->is_valid() ) {
    $tabs_component->save();
}
```

### 3. Create Fields

```php
use SpiderBoxes\Database\Models\Field;

$field = new Field(
    array(
        'type'        => 'text',
        'parent'      => 'general_tab',
        'title'       => 'Subtitle',
        'description' => 'Enter a subtitle',
        'context'     => 'post',
        'value'       => '',
        'settings'    => array(
            'placeholder' => 'Enter subtitle...',
            'required'    => false,
            'maxlength'   => 100,
        ),
    )
);

// Validate
if ( $field->is_valid() ) {
    $field->save();
}

// Get validation errors
$errors = $field->get_validation_errors();
```

### 4. Update Fields

```php
// Load existing field
$field = Field::find( $field_id );

// Update attributes
$field->fill(
    array(
        'title'       => 'Updated Title',
        'description' => 'Updated description',
    )
);

// Check if dirty
if ( $field->is_dirty( 'title' ) ) {
    $field->save();
}
```

### 5. Query Fields

```php
use SpiderBoxes\Database\Repositories\FieldRepository;

$field_repo = new FieldRepository();

// Get all fields by context
$fields = $field_repo->get_by_context( 'post' );

// Get field by name
$field = $field_repo->get_by_name( 'custom_subtitle' );

// Delete field
$field_repo->delete( $field_id );
```

---

## ⚛️ React Integration

### Architecture Overview

The React integration uses a **universal metabox rendering system** with a single `MetaboxApp` component that can render ANY structure registered in PHP.

**Key Concept:** You don't create separate React components for each metabox. The `MetaboxApp` component dynamically renders any section/component/field structure based on a `section_id` parameter.

### API Integration

#### 1. useAPI Hook

```typescript
// src/hooks/useAPI.ts
const { get, post, put, del } = useAPI();

// Fetch ANY metabox structure by section_id
const structure = await get("/metabox/structure", {
  section_id: "my_section",
  context: "post",
  object_id: 123
});

// Save field values
const result = await post("/metabox/save", {
  section_id: "my_section",
  context: "post",
  object_id: 123,
  fields: { field_id: "value" }
});
```

#### 2. Universal MetaboxApp Component

The `MetaboxApp` is a universal component that renders ANY metabox structure:

```typescript
import { MetaboxApp } from "./MetaboxApp";

// Render any section by passing section_id
<MetaboxApp 
  sectionId="my_section"
  context="post"
  objectId={123}
/>
```

The component automatically:
- Fetches structure from REST API based on `section_id`
- Renders components (tabs, accordion, rows)
- Uses `DynamicFieldRenderer` for all fields
- Manages form state with TanStack Form
- Saves to WordPress meta tables

#### 3. DynamicFieldRenderer Component

The `DynamicFieldRenderer` handles all field types and is used internally by `MetaboxApp`:

```typescript
import { DynamicFieldRenderer } from "./DynamicFieldRenderer";

<DynamicFieldRenderer
  field={field}
  formApi={form}
/>
```

#### 4. Supported Field Types

- `text` - Text input
- `textarea` - Multiline text
- `select` - Dropdown select
- `checkbox` - Single checkbox
- `radio` - Radio button group
- `switcher` - Toggle switch
- `range` - Range slider
- `datetime` - Date/time picker
- `media` - Media uploader
- `wysiwyg` - Rich text editor
- `repeater` - Repeatable field groups

### REST API Endpoints

#### Universal Metabox Endpoints

```
GET  /wp-json/spider-boxes/v1/metabox/structure?section_id=X&context=post&object_id=123
POST /wp-json/spider-boxes/v1/metabox/save
```

**Parameters:**
- `section_id` (required): ID of registered section
- `context`: `post`, `comment`, or `term` (default: `post`)
- `object_id`: Load existing meta values (default: `0`)

**Save Payload:**
```json
{
  "section_id": "my_section",
  "context": "post",
  "object_id": 123,
  "fields": {
    "field_id": "value"
  }
}
```

#### Review Endpoints

```
GET    /wp-json/spider-boxes/v1/reviews
POST   /wp-json/spider-boxes/v1/reviews
GET    /wp-json/spider-boxes/v1/reviews/{id}
PUT    /wp-json/spider-boxes/v1/reviews/{id}
DELETE /wp-json/spider-boxes/v1/reviews/{id}
GET    /wp-json/spider-boxes/v1/reviews/fields
```

---

## 📝 Example Implementation

### Complete Example: Custom Post Metabox

See `includes/Admin/ExampleMetabox.php` for a complete working example that demonstrates the universal metabox system.

**Features Demonstrated:**
- Section registration (`example_section`)
- Tabs component with 3 tabs (General, SEO, Advanced)
- Row/column layout for SEO fields
- Accordion component in Advanced tab
- 15+ different field types
- Universal React rendering (no custom React component needed)
- Form validation
- Automatic meta save to `post_meta` table

**Enable the Example:**
1. Go to **Spider Boxes → Settings**
2. Check "Enable Example Metabox"
3. Save settings
4. View **Spider Boxes** main page to see the universal MetaboxApp render the example
5. Edit any post to see the PHP-rendered example metabox

**How It Works:**
```php
// 1. PHP: Register structure (ExampleMetabox.php)
$section_registry->register_section('example_section', [...]);
$field_registry->register_field('my_field', [...]);

// 2. PHP: Pass section_id to React (AdminPages.php)
<div 
  id="spider-boxes-main-app" 
  data-section-id="example_section"
  data-context="post"
></div>

// 3. React: MetaboxApp renders it automatically (admin.tsx)
<MetaboxApp sectionId="example_section" context="post" objectId={0} />
```

**No custom React component needed!** The universal `MetaboxApp` handles everything.

### WooCommerce Reviews Example

See `includes/WooCommerce/ReviewsManager.php` and `src/components/ReviewsApp.tsx` for a complete WooCommerce reviews implementation.

**Features:**
- Review listing with pagination, sorting, filtering
- Dynamic field rendering for review creation/editing
- Custom review fields (images, videos, etc.)
- Bulk operations
- Status management (approve, spam, trash)

---

## 📚 API Reference

### FieldRegistry Methods

```php
// Register a field
$field_registry->register_field( string $id, array $config ): bool

// Get a field
$field_registry->get_field( string $id ): ?array

// Get all fields
$field_registry->get_all_fields(): array

// Get fields collection
$field_registry->get_fields(): \Illuminate\Support\Collection

// Unregister a field
$field_registry->unregister_field( string $id ): bool
```

### ComponentRegistry Methods

```php
// Register a component
$component_registry->register_component( string $id, array $config ): bool

// Get a component
$component_registry->get_component( string $id ): ?array

// Get all components
$component_registry->get_all_components(): array
```

### SectionRegistry Methods

```php
// Register a section
$section_registry->register_section( string $id, array $config ): bool

// Get a section
$section_registry->get_section( string $id ): ?array

// Get all sections
$section_registry->get_all_sections(): array
```

### Field Model Methods

```php
// Create/update
$field = new Field( array $attributes );
$field->save(): bool
$field->update( array $attributes ): bool

// Validation
$field->is_valid(): bool
$field->get_validation_errors(): array

// Attributes
$field->get_attribute( string $key ): mixed
$field->set_attribute( string $key, mixed $value ): void
$field->fill( array $attributes ): void

// Dirty checking
$field->is_dirty( string $key ): bool
$field->get_dirty(): array

// Serialization
$field->to_array(): array
$field->to_json(): string
```

---

## 🧪 Testing

### Running Tests

```bash
# Run all tests
./vendor/bin/phpunit

# Run specific test file
./vendor/bin/phpunit tests/MetaboxStructureTest.php

# Run with coverage
./vendor/bin/phpunit --coverage-html coverage
```

### Test Coverage

See `tests/MetaboxStructureTest.php` for comprehensive examples:

- ✅ PHP Registry approach tests
- ✅ Database Model approach tests
- ✅ Complete nested structure tests
- ✅ Field manipulation tests
- ✅ Validation tests
- ✅ Serialization tests
- ✅ WooCommerce integration tests

**12 Tests, 65 Assertions - All Passing**

---

## 🔌 Hooks & Filters

### Actions

```php
// Plugin initialization
do_action( 'spider_boxes_init', $plugin );

// After example metabox registration
do_action( 'spider_boxes_after_example_metabox_registration', $example_metabox );

// After example metabox render
do_action( 'spider_boxes_after_example_metabox_render', $post, $example_metabox );

// Review lifecycle
do_action( 'spider_boxes_review_created', $review_id, $data );
do_action( 'spider_boxes_review_updated', $review_id, $data );
do_action( 'spider_boxes_review_reply_created', $comment_id, $review_id, $content );

// Meta save
do_action( 'spider_boxes_save_example_metabox', $post_id, $post, $example_metabox );
do_action( 'spider_boxes_save_review_meta', $comment_id, $_POST );
```

### Filters

```php
// Modify example fields
apply_filters( 'spider_boxes_example_fields', $fields, $sections, $components, $example_metabox );

// Modify review fields
apply_filters( 'spider_boxes_review_fields', $review_fields, $reviews_manager );
apply_filters( 'spider_boxes_merged_review_fields', $merged_fields, $registry_fields, $db_fields, $reviews_manager );

// Modify REST responses
apply_filters( 'spider_boxes_rest_example_fields_response', $response_data, $request );
apply_filters( 'spider_boxes_rest_example_structure_response', $response_data, $request );
apply_filters( 'spider_boxes_rest_reviews_response', $result, $request );
apply_filters( 'spider_boxes_format_review', $formatted, $comment );
```

---

## 🚀 Best Practices

### When to Use PHP Registry

- Plugin/theme developers creating fixed metaboxes
- Performance-critical scenarios
- Simple, static field configurations
- No need for admin visual editing

### When to Use Database Models

- End-users need to create/modify metaboxes
- Dynamic field configurations
- Visual builder requirements
- Full validation and persistence needed

### Combining Both Approaches

You can mix both approaches! The system merges fields from both sources:

```php
// In ReviewsManager::get_review_fields()
$registry_fields = $this->field_registry->get_fields()->filter(...);
$db_fields = DatabaseManager::get_all_fields( 'review' );

// Database fields override registry fields with same ID
$merged_fields = array_merge( $registry_fields, $db_fields );
```

---

## 📄 License

This plugin framework is part of the Spider Boxes plugin for WordPress.

---

## 🤝 Contributing

Contributions are welcome! Please follow WordPress coding standards and include tests for new features.

---

## 📞 Support

For issues and questions:
- Check the example implementation in `includes/Admin/ExampleMetabox.php`
- Review test cases in `tests/MetaboxStructureTest.php`
- Examine React components in `src/components/`

---

**Built with ❤️ for WordPress developers**
