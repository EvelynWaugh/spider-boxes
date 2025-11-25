# Universal Metabox System - Summary

## ✅ Completed Implementation

The Spider Boxes framework now has a **universal metabox rendering system** that can handle ANY structure you register in PHP without creating custom React components.

## 🎯 What Changed

### Before (Incorrect Understanding)
- ❌ Create ExampleMetaboxController.php for example metabox
- ❌ Create ExampleMetaboxApp.tsx for example metabox
- ❌ Create ProductMetaboxController.php for product metabox
- ❌ Create ProductMetaboxApp.tsx for product metabox
- ❌ Repeat for every metabox type...

### After (Correct Implementation)
- ✅ **One generic MetaboxController.php** - handles ALL metaboxes
- ✅ **One generic MetaboxApp.tsx** - renders ANY structure
- ✅ Just register your structure in PHP (FieldRegistry, ComponentRegistry, SectionRegistry)
- ✅ Point React to section_id via data attributes
- ✅ Done!

## 📁 Key Files

### PHP Backend

**`includes/API/Controllers/MetaboxController.php`** (NEW)
- Generic controller that works with ANY registered section
- Two endpoints:
  - `GET /metabox/structure?section_id=X&context=post&object_id=123`
  - `POST /metabox/save` with fields data
- Handles post_meta, comment_meta, term_meta based on context
- Validates permissions based on context

**`includes/API/RestRoutes.php`** (UPDATED)
- Now instantiates MetaboxController with DI
- Removed ExampleMetaboxController reference

**`includes/Admin/AdminPages.php`** (UPDATED)
- Passes `data-section-id`, `data-context`, `data-object-id` to React
- Allows filtering via hooks:
  - `spider_boxes_main_page_section_id`
  - `spider_boxes_main_page_context`
  - `spider_boxes_main_page_object_id`

**`includes/Admin/ExampleMetabox.php`** (UNCHANGED)
- Demonstrates the pattern
- Registers example_section, tabs, fields
- This is just ONE example - you can create similar classes for any metabox

### React Frontend

**`src/components/MetaboxApp.tsx`** (NEW)
- Universal component that renders ANY section structure
- Accepts props: `sectionId`, `context`, `objectId`
- Recursively renders:
  - Tabs → TabsComponent with TabsTrigger/TabsContent
  - Accordion → Collapsible panels
  - Row → Grid layout with columns
  - Fields → DynamicFieldRenderer
- Handles form state with TanStack Form
- Saves via POST to `/metabox/save`

**`src/admin.tsx`** (UPDATED)
- Reads `data-section-id` from DOM
- Passes to `<MetaboxApp sectionId={...} />`
- No longer hardcoded to ExampleMetaboxApp

**`src/hooks/useAPI.ts`** (UPDATED)
- `get()` method now accepts query parameters
- Example: `get('/metabox/structure', { section_id: 'X', context: 'post' })`

## 🔌 How to Use

### 1. Register Your Structure in PHP

```php
class MyCustomMetabox {
    public function __construct(
        FieldRegistry $field_registry,
        SectionRegistry $section_registry
    ) {
        // Register section
        $section_registry->register_section('my_section', [
            'type' => 'section',
            'title' => 'My Settings',
            'context' => 'post',
        ]);
        
        // Register fields
        $field_registry->register_field('my_field', [
            'type' => 'text',
            'parent' => 'my_section',
            'title' => 'My Field',
            'context' => 'post',
        ]);
    }
}
```

### 2. Add React Container with Data Attributes

```php
<div 
    id="my-metabox-app" 
    data-section-id="my_section"
    data-context="post"
    data-object-id="<?php echo $post->ID; ?>"
></div>
```

### 3. Bootstrap React (if not using main app)

```tsx
const root = document.getElementById("my-metabox-app");
if (root) {
  ReactDOM.createRoot(root).render(
    <QueryClientProvider client={queryClient}>
      <MetaboxApp 
        sectionId={root.dataset.sectionId!}
        context={root.dataset.context as "post"}
        objectId={parseInt(root.dataset.objectId || "0")}
      />
    </QueryClientProvider>
  );
}
```

## 🎨 Supported Features

### Component Types
- ✅ Tabs (with Tab children)
- ✅ Accordion (with Pane children)
- ✅ Row/Column grid layouts
- ✅ Direct field rendering

### Field Types
- ✅ All 13 registered field types (text, textarea, select, react-select, checkbox, radio, switcher, media, wysiwyg, datetime, range, repeater, button)
- ✅ Validation support
- ✅ Conditional logic (can be implemented via hooks)

### Meta Storage
- ✅ post_meta (update_post_meta)
- ✅ comment_meta (update_comment_meta)
- ✅ term_meta (update_term_meta)

### Security
- ✅ Permission checks based on context
- ✅ WordPress nonce verification
- ✅ Object existence validation
- ✅ Field registration validation

## 🔒 Hooks & Filters

### Filters
- `spider_boxes_metabox_structure` - Modify structure before sending to React
- `spider_boxes_before_save_field` - Validate/sanitize field value
- `spider_boxes_main_page_section_id` - Change which section renders on main page
- `spider_boxes_main_page_context` - Change context
- `spider_boxes_main_page_object_id` - Change object ID

### Actions
- `spider_boxes_after_save_field` - Run after individual field save
- `spider_boxes_after_save_metabox` - Run after all fields saved

## 📚 Documentation

- **REACT_METABOX_GENERATION.md** - Complete guide with examples
- **README.md** - Framework overview
- **WORKFLOW.md** - End-to-end workflow

## ✨ Benefits

1. **No duplicate code** - One component handles all metaboxes
2. **Developer-friendly** - Just register in PHP, no React needed
3. **Flexible** - Any structure (tabs, accordions, columns)
4. **Type-safe** - TypeScript interfaces
5. **Extensible** - Hooks and filters everywhere
6. **Fast** - TanStack Query caching
7. **Clean** - Separation of concerns (PHP registry, REST API, React view)

## 🚀 Next Steps

The system is production-ready. You can now:

1. Create metaboxes for posts, products, categories, etc.
2. Just register structure in PHP
3. Let MetaboxApp handle the rendering
4. Data saves to WordPress meta automatically

**No need to write custom React components for each metabox!**
