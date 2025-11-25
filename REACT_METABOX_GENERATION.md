# Universal Metabox Rendering - React Integration

This document explains how Spider Boxes renders **any** PHP-registered metabox structure (sections, components, fields) dynamically in React using a single universal component.

## 🎯 Core Concept

**You don't create a new React component for each metabox.** Instead:

1. **Register your structure in PHP** using the Registry API (sections, components, fields)
2. **The generic `MetaboxApp`** component automatically fetches and renders it
3. **Data is saved** to WordPress meta tables (post_meta, comment_meta, term_meta)

This is **NOT** about creating "example metaboxes" - it's a **real, production-ready system** that handles any structure you define.

## 📋 System Flow

```
1. PHP: Register Structure
   ↓
   Section (example_section)
   ├── Component (tabs_example)
   │   ├── Tab (general_tab)
   │   │   ├── Field (post_subtitle)
   │   │   └── Field (post_author)
   │   └── Tab (seo_tab)
   │       ├── Field (meta_title)
   │       └── Field (meta_description)
   
2. REST API: Fetch Structure
   ↓
   GET /wp-json/spider-boxes/v1/metabox/structure
   ?section_id=example_section&context=post&object_id=123
   
3. React: MetaboxApp Component
   ↓
   Dynamically renders based on structure
   - Tabs → TabsComponent
   - Accordion → AccordionComponent
   - Fields → DynamicFieldRenderer
   
4. Save: POST to REST API
   ↓
   POST /wp-json/spider-boxes/v1/metabox/save
   { context: "post", object_id: 123, fields: {...} }
   
5. WordPress: update_post_meta()
   ↓
   Saved to wp_postmeta table
```

## 🔧 Usage Examples

### Example 1: Post Metabox (ExampleMetabox.php already does this)

The `ExampleMetabox.php` demonstrates the complete pattern:

```php
// 1. Register section
$this->section_registry->register_section(
    'example_section',
    array(
        'type'        => 'section',
        'title'       => 'Post Settings',
        'description' => 'Configure post options',
        'context'     => 'post',
    )
);

// 2. Register tabs component
$this->component_registry->register_component(
    'tabs_example',
    array(
        'type'   => 'tabs',
        'parent' => 'example_section',
        'title'  => 'Settings Tabs',
        'context' => 'post',
    )
);

// 3. Register tab
$this->component_registry->register_component(
    'general_tab',
    array(
        'type'   => 'tab',
        'parent' => 'tabs_example',
        'title'  => 'General',
        'context' => 'post',
    )
);

// 4. Register fields
$this->field_registry->register_field(
    'post_subtitle',
    array(
        'type'        => 'text',
        'parent'      => 'general_tab',
        'title'       => 'Post Subtitle',
        'description' => 'Enter a subtitle for this post',
        'context'     => 'post',
    )
);
```

**React automatically renders this** by pointing to section ID:

```tsx
// In your admin page
<div 
    id="spider-boxes-main-app" 
    data-section-id="example_section"
    data-context="post"
    data-object-id="<?php echo get_the_ID(); ?>"
></div>
```

```tsx
// admin.tsx loads it automatically
const sectionId = mainAppRoot.dataset.sectionId; // "example_section"
const context = mainAppRoot.dataset.context; // "post"
const objectId = parseInt(mainAppRoot.dataset.objectId); // 123

<MetaboxApp sectionId={sectionId} context={context} objectId={objectId} />
```

### Example 2: Product Metabox

Create a new PHP class:

```php
namespace SpiderBoxes\Admin;

class ProductMetabox {
    
    public function __construct(
        FieldRegistry $field_registry,
        ComponentRegistry $component_registry,
        SectionRegistry $section_registry
    ) {
        $this->field_registry = $field_registry;
        $this->component_registry = $component_registry;
        $this->section_registry = $section_registry;
        
        add_action('add_meta_boxes', array($this, 'register_metabox'));
    }
    
    public function register_metabox() {
        // Register section
        $this->section_registry->register_section(
            'product_options',
            array(
                'type' => 'section',
                'title' => 'Product Options',
                'context' => 'post',
            )
        );
        
        // Register fields
        $this->field_registry->register_field(
            'product_sku',
            array(
                'type' => 'text',
                'parent' => 'product_options',
                'title' => 'SKU',
                'context' => 'post',
            )
        );
        
        $this->field_registry->register_field(
            'product_price',
            array(
                'type' => 'text',
                'parent' => 'product_options',
                'title' => 'Price',
                'context' => 'post',
            )
        );
        
        // Add WordPress metabox
        add_meta_box(
            'spider_product_options',
            __('Product Options', 'spider-boxes'),
            array($this, 'render_metabox'),
            'product',
            'normal',
            'high'
        );
    }
    
    public function render_metabox($post) {
        // React will render it
        ?>
        <div 
            id="product-metabox-app" 
            data-section-id="product_options"
            data-context="post"
            data-object-id="<?php echo $post->ID; ?>"
        ></div>
        <?php
    }
}
```

Then in your JS:

```tsx
// Enqueue script for post edit screen
const productMetaboxRoot = document.getElementById("product-metabox-app");
if (productMetaboxRoot) {
  const sectionId = productMetaboxRoot.dataset.sectionId;
  const context = productMetaboxRoot.dataset.context;
  const objectId = parseInt(productMetaboxRoot.dataset.objectId || "0");

  ReactDOM.createRoot(productMetaboxRoot).render(
    <QueryClientProvider client={queryClient}>
      <MetaboxApp sectionId={sectionId} context={context} objectId={objectId} />
    </QueryClientProvider>
  );
}
```

**That's it!** No need to create ProductMetaboxApp.tsx. The universal `MetaboxApp` handles everything.

### Example 3: Term Meta (Category/Tag Fields)

```php
class TaxonomyMetabox {
    
    public function register_metabox() {
        $this->section_registry->register_section(
            'category_settings',
            array(
                'type' => 'section',
                'title' => 'Category Settings',
                'context' => 'term', // Note: context is 'term'
            )
        );
        
        $this->field_registry->register_field(
            'category_icon',
            array(
                'type' => 'media',
                'parent' => 'category_settings',
                'title' => 'Category Icon',
                'context' => 'term',
            )
        );
    }
}
```

```php
// In term edit screen
<div 
    id="category-meta-app" 
    data-section-id="category_settings"
    data-context="term"
    data-object-id="<?php echo $term->term_id; ?>"
></div>
```

## 🗂️ File Structure

```
includes/
  Admin/
    ExampleMetabox.php      ← Example implementation
    ProductMetabox.php      ← Your custom metabox
    
  API/
    Controllers/
      MetaboxController.php  ← Generic controller (handles ALL metaboxes)
      
  Core/
    FieldRegistry.php       ← Register fields
    ComponentRegistry.php   ← Register components
    SectionRegistry.php     ← Register sections

src/
  components/
    MetaboxApp.tsx          ← Universal React component (renders ANY structure)
    DynamicFieldRenderer.tsx ← Handles all field types
    
  admin.tsx                 ← Bootstraps MetaboxApp
```

## 🔌 REST API Endpoints

### GET `/wp-json/spider-boxes/v1/metabox/structure`

Fetches any registered section structure.

**Parameters:**
- `section_id` (required): Section ID to fetch
- `context` (required): `post`, `comment`, or `term`
- `object_id` (optional): Load existing meta values for this object

**Response:**
```json
{
  "section": {
    "id": "example_section",
    "title": "Post Settings",
    "type": "section"
  },
  "components": [
    {
      "id": "tabs_example",
      "type": "tabs",
      "parent": "example_section",
      "title": "Settings Tabs"
    },
    {
      "id": "general_tab",
      "type": "tab",
      "parent": "tabs_example",
      "title": "General"
    }
  ],
  "fields": {
    "post_subtitle": {
      "id": "post_subtitle",
      "type": "text",
      "parent": "general_tab",
      "title": "Post Subtitle",
      "value": "My subtitle" // Loaded from post_meta if object_id provided
    }
  }
}
```

### POST `/wp-json/spider-boxes/v1/metabox/save`

Saves field values to WordPress meta tables.

**Body:**
```json
{
  "section_id": "example_section",
  "context": "post",
  "object_id": 123,
  "fields": {
    "post_subtitle": "My new subtitle",
    "meta_title": "SEO Title"
  }
}
```

**Response:**
```json
{
  "success": true,
  "saved_fields": ["post_subtitle", "meta_title"],
  "saved_count": 2,
  "message": "Saved 2 field(s) successfully"
}
```

## 🎨 Supported Component Types

The MetaboxApp automatically renders these component types:

| Type | Description | Children |
|------|-------------|----------|
| `tabs` | Tab navigation | `tab` components |
| `accordion` | Collapsible panels | `pane` components |
| `row` | Grid layout | `column` components |
| `tab` | Individual tab | Fields |
| `pane` | Accordion panel | Fields |
| `column` | Grid column | Fields |

## 📝 Supported Field Types

All field types registered in `FieldRegistry` are automatically handled by `DynamicFieldRenderer`:

- `text` - Text input
- `textarea` - Multi-line text
- `select` - Dropdown select
- `react-select` - Advanced select with search/async
- `checkbox` - Checkboxes
- `radio` - Radio buttons
- `switcher` - Toggle switch
- `media` - Media upload
- `wysiwyg` - Rich text editor
- `datetime` - Date/time picker
- `range` - Slider
- `repeater` - Repeating field groups

## 🔄 How It Works Internally

1. **PHP registers structure** to in-memory Collections
2. **MetaboxController** exposes generic REST endpoints
3. **React fetches structure** via TanStack Query
4. **MetaboxApp recursively renders**:
   - Loops through components
   - Identifies component type (tabs, accordion, row)
   - Renders appropriate wrapper
   - Finds child fields by `parent` ID
   - Passes each field to DynamicFieldRenderer
5. **TanStack Form** manages form state
6. **On save**, posts to REST API
7. **Controller saves** to appropriate meta table based on context

## 🎯 Key Takeaways

1. ✅ **One React component** (`MetaboxApp`) renders all metaboxes
2. ✅ **No need** to create ReviewsApp, ProductApp, CategoryApp, etc.
3. ✅ **Just register** your structure in PHP
4. ✅ **Pass section_id** via data attributes
5. ✅ **Saves automatically** to WordPress meta tables
6. ✅ **Works for** posts, comments, terms - any context

## 🚀 Next Steps

1. Look at `ExampleMetabox.php` - this demonstrates the complete pattern
2. Create your own PHP class following the same structure
3. Register it in `Plugin.php` via DI container
4. Add div with `data-section-id` attribute where you want it rendered
5. Done! No React coding needed.

## 🔧 Advanced: Hooks & Filters

### PHP Filters

```php
// Filter metabox structure before sending to React
add_filter('spider_boxes_metabox_structure', function($response, $section_id, $context, $object_id) {
    // Modify structure
    return $response;
}, 10, 4);

// Filter field value before saving
add_filter('spider_boxes_before_save_field', function($value, $field_id, $field, $context, $object_id) {
    // Sanitize/validate
    return $value;
}, 10, 5);
```

### PHP Actions

```php
// After field is saved
add_action('spider_boxes_after_save_field', function($field_id, $value, $field, $context, $object_id) {
    // Do something after save
}, 10, 5);

// After all fields in metabox are saved
add_action('spider_boxes_after_save_metabox', function($saved_fields, $section_id, $context, $object_id) {
    // Bulk processing
}, 10, 4);
```

## 📚 Related Documentation

- **README.md** - Framework overview and complete API reference
- **WORKFLOW.md** - Detailed end-to-end workflow with code examples
- **DATABASE_INTEGRATION_COMPLETE.md** - Database Models approach (alternative to Registry)
