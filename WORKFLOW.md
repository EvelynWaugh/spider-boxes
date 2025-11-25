# Universal Metabox System - Complete Workflow

This document shows the complete end-to-end workflow of how the Spider Boxes universal metabox system works, from PHP registration to React rendering and meta saving.

## 📊 System Architecture

```
┌─────────────────────────────────────────────────────────────┐
│              SPIDER BOXES UNIVERSAL METABOX SYSTEM          │
└─────────────────────────────────────────────────────────────┘

┌──────────────────────┐         ┌──────────────────────┐
│  PHP BACKEND         │         │  REACT FRONTEND      │
│                      │         │                      │
│  ┌────────────────┐  │  REST   │  ┌────────────────┐  │
│  │   Registries   │◄─┼─────────┼─►│   MetaboxApp   │  │
│  │  • Field       │  │   API   │  │   (Universal)  │  │
│  │  • Component   │  │         │  └────────────────┘  │
│  │  • Section     │  │         │         ▼            │
│  └────────────────┘  │         │  ┌────────────────┐  │
│         │            │         │  │Dynamic Field   │  │
│         ▼            │         │  │  Renderer      │  │
│  ┌────────────────┐  │         │  └────────────────┘  │
│  │ Metabox        │  │         │         ▼            │
│  │ Controller     │  │         │  ┌────────────────┐  │
│  │  (Generic)     │  │         │  │  TanStack      │  │
│  └────────────────┘  │         │  │  Form/Query    │  │
│         │            │         │  └────────────────┘  │
│         ▼            │         │                      │
│  ┌────────────────┐  │         └──────────────────────┘
│  │  WordPress     │  │
│  │  Meta Tables   │  │
│  │  • post_meta   │  │
│  │  • comment_meta│  │
│  │  • term_meta   │  │
│  └────────────────┘  │
└──────────────────────┘
```

## 🔄 Complete Workflow

### Step 1: Enable Example Metabox

**User Action:** Navigate to Spider Boxes → Settings, check "Enable Example Metabox"

**Code Path:**
1. User checks checkbox in `AdminPages::render_settings_page()`
2. WordPress saves to `spider_boxes_options` in wp_options table
3. Setting: `enable_example_metabox` = `'1'`

**File:** `includes/Admin/AdminPages.php`

```php
add_settings_field(
    'enable_example_metabox',
    __( 'Enable Example Metabox', 'spider-boxes' ),
    array( $this, 'render_checkbox_field' ),
    'spider_boxes_settings',
    'spider_boxes_general',
    array(
        'name'        => 'enable_example_metabox',
        'description' => __( 'Enable example metabox...', 'spider-boxes' ),
    )
);
```

---

### Step 2: Plugin Initialization

**Code Path:**
1. WordPress loads plugin: `spider-boxes.php`
2. Instantiates `Plugin::get_instance()`
3. DI Container built with PHP-DI
4. All registries and components initialized

**File:** `includes/Plugin.php`

```php
private function setup_container() {
    $builder = new ContainerBuilder();
    $builder->addDefinitions(
        array(
            FieldRegistry::class => \DI\autowire(),
            ComponentRegistry::class => \DI\autowire(),
            SectionRegistry::class => \DI\autowire(),
            RestRoutes::class => \DI\autowire(),
            // ... more definitions
        )
    );
    $this->container = $builder->build();
}

private function init_components() {
    $this->container->get( FieldRegistry::class );
    $this->container->get( ComponentRegistry::class );
    $this->container->get( SectionRegistry::class );
    $this->container->get( ExampleMetabox::class ); // Example implementation
}
```

---

### Step 3: Register Structure in PHP

**Code Path:**
1. `ExampleMetabox::__construct()` called by DI
2. Checks if setting is enabled
3. Registers section, components, and fields to in-memory registries
4. Hooks into `add_meta_boxes`

**File:** `includes/Admin/ExampleMetabox.php`

```php
public function __construct(
    FieldRegistry $field_registry,
    ComponentRegistry $component_registry,
    SectionRegistry $section_registry
) {
    $this->field_registry = $field_registry;
    $this->component_registry = $component_registry;
    $this->section_registry = $section_registry;
    
    $options = get_option( 'spider_boxes_options', array() );
    $enabled = isset( $options['enable_example_metabox'] ) && '1' === $options['enable_example_metabox'];
    
    if ( $enabled ) {
        add_action( 'add_meta_boxes', array( $this, 'register_metabox' ) );
    }
}

public function register_metabox() {
    // 1. Register section
    $this->section_registry->register_section(
        'example_section',
        array(
            'type' => 'section',
            'title' => 'Post Details & Settings',
            'context' => 'post',
        )
    );
    
    // 2. Register tabs component
    $this->component_registry->register_component(
        'example_tabs',
        array(
            'type' => 'tabs',
            'parent' => 'example_section',
            'title' => 'Settings Tabs',
            'context' => 'post',
        )
    );
    
    // 3. Register tab components
    $this->component_registry->register_component(
        'general_tab',
        array(
            'type' => 'tab',
            'parent' => 'example_tabs',
            'title' => 'General',
            'context' => 'post',
        )
    );
    
    // 4. Register fields
    $this->field_registry->register_field(
        'example_subtitle',
        array(
            'type' => 'text',
            'parent' => 'general_tab',
            'title' => 'Post Subtitle',
            'context' => 'post',
        )
    );
    
    // ... more components and fields
}
```

**Result:**
- Section: `example_section` stored in `SectionRegistry` Collection
- Components: `example_tabs`, `general_tab`, `seo_tab`, etc. in `ComponentRegistry`
- Fields: `example_subtitle`, `example_meta_title`, etc. in `FieldRegistry`

---

### Step 4: REST API Initialization

**Code Path:**
1. WordPress fires `rest_api_init` action
2. `Plugin::init_rest_api()` instantiates `RestRoutes` via DI
3. `RestRoutes::__construct()` receives registries via DI
4. Generic `MetaboxController` registered with access to all registries

**File:** `includes/API/RestRoutes.php`

```php
public function __construct(
    SectionRegistry $section_registry,
    ComponentRegistry $component_registry,
    FieldRegistry $field_registry
) {
    $this->section_registry = $section_registry;
    $this->component_registry = $component_registry;
    $this->field_registry = $field_registry;
    
    $this->init_controllers();
    $this->register_routes();
}

private function init_controllers() {
    $this->controllers = array(
        'metabox' => new MetaboxController(
            $this->section_registry,
            $this->component_registry,
            $this->field_registry
        ),
        // ... other controllers
    );
}
```

**File:** `includes/API/Controllers/MetaboxController.php`

```php
public function register_routes() {
    // Get structure endpoint
    register_rest_route(
        $this->namespace,
        '/metabox/structure',
        array(
            'methods' => 'GET',
            'callback' => array( $this, 'get_structure' ),
            'permission_callback' => array( $this, 'check_permission' ),
            'args' => array(
                'section_id' => array(
                    'required' => true,
                    'type' => 'string',
                ),
                'context' => array(
                    'required' => false,
                    'type' => 'string',
                    'default' => 'post',
                ),
                'object_id' => array(
                    'required' => false,
                    'type' => 'integer',
                    'default' => 0,
                ),
            ),
        )
    );
    
    // Save meta endpoint
    register_rest_route(
        $this->namespace,
        '/metabox/save',
        array(
            'methods' => 'POST',
            'callback' => array( $this, 'save_meta' ),
            'permission_callback' => array( $this, 'check_permission' ),
        )
    );
}
```

**Endpoints Created:**
- `GET /wp-json/spider-boxes/v1/metabox/structure?section_id=example_section&context=post&object_id=123`
- `POST /wp-json/spider-boxes/v1/metabox/save`

---

### Step 5: Admin Page Renders

**Code Path:**
1. User visits **Spider Boxes** admin page
2. `AdminPages::render_main_page()` checks if example metabox is enabled
3. If enabled, renders div with data attributes
4. Section ID can be filtered via `spider_boxes_main_page_section_id` hook

**File:** `includes/Admin/AdminPages.php`

```php
public function render_main_page() {
    $options = get_option( 'spider_boxes_options', array() );
    $enabled = isset( $options['enable_example_metabox'] ) && '1' === $options['enable_example_metabox'];
    
    $section_id = apply_filters( 'spider_boxes_main_page_section_id', 'example_section' );
    $context = apply_filters( 'spider_boxes_main_page_context', 'post' );
    $object_id = apply_filters( 'spider_boxes_main_page_object_id', 0 );
    ?>
    <div class="wrap">
        <h1><?php echo esc_html( get_admin_page_title() ); ?></h1>
        
        <?php if ( $enabled ) : ?>
            <div 
                id="spider-boxes-main-app" 
                data-section-id="<?php echo esc_attr( $section_id ); ?>"
                data-context="<?php echo esc_attr( $context ); ?>"
                data-object-id="<?php echo esc_attr( $object_id ); ?>"
            ></div>
        <?php endif; ?>
    </div>
    <?php
}
```

**HTML Output:**
```html
<div 
    id="spider-boxes-main-app" 
    data-section-id="example_section"
    data-context="post"
    data-object-id="0"
></div>
```

---

### Step 6: React App Loads

**Code Path:**
1. WordPress enqueues `assets/dist/admin.js`
2. `src/admin.tsx` executes
3. Finds `#spider-boxes-main-app` element
4. Reads data attributes
5. Renders universal `MetaboxApp` component

**File:** `src/admin.tsx`

```typescript
const queryClient = new QueryClient({
  defaultOptions: {
    queries: {
      retry: 1,
      staleTime: 5 * 60 * 1000,
    },
  },
});

// Universal Metabox App for any registered section
const mainAppRoot = document.getElementById("spider-boxes-main-app");
if (mainAppRoot) {
  const sectionId = mainAppRoot.dataset.sectionId || "example_section";
  const context = (mainAppRoot.dataset.context || "post") as "post" | "comment" | "term";
  const objectId = parseInt(mainAppRoot.dataset.objectId || "0", 10);

  ReactDOM.createRoot(mainAppRoot).render(
    <React.StrictMode>
      <QueryClientProvider client={queryClient}>
        <MetaboxApp 
          sectionId={sectionId} 
          context={context} 
          objectId={objectId} 
        />
      </QueryClientProvider>
    </React.StrictMode>
  );
}
```

---

### Step 7: Fetch Structure via TanStack Query

**Code Path:**
1. `MetaboxApp` component mounts
2. `useQuery` hook triggers API call
3. `useAPI().get()` fetches from REST endpoint
4. Data cached by TanStack Query

**File:** `src/components/MetaboxApp.tsx`

```typescript
const { get, post } = useAPI();

const { data: structureData, isLoading } = useQuery<MetaboxStructure>({
  queryKey: ["metabox-structure", sectionId, context, objectId],
  queryFn: () =>
    get(`/metabox/structure`, {
      section_id: sectionId,
      context,
      object_id: objectId,
    }),
});
```

**API Request:**
```
GET /wp-json/spider-boxes/v1/metabox/structure?section_id=example_section&context=post&object_id=0
Headers: X-WP-Nonce: abc123...
```

---

### Step 8: Controller Fetches Structure

**Code Path:**
1. `MetaboxController::get_structure()` receives request
2. Validates section_id parameter
3. Fetches section from `SectionRegistry`
4. Fetches components filtered by parent and context
5. Fetches fields filtered by context
6. If object_id provided, loads existing meta values
7. Applies `spider_boxes_metabox_structure` filter
8. Returns JSON response

**File:** `includes/API/Controllers/MetaboxController.php`

```php
public function get_structure( $request ) {
    $section_id = $request->get_param( 'section_id' );
    $context = $request->get_param( 'context' );
    $object_id = $request->get_param( 'object_id' );
    
    // Get section
    $section = $this->section_registry->get_section( $section_id );
    
    if ( ! $section ) {
        return new WP_Error(
            'section_not_found',
            sprintf( 'Section with ID "%s" not found', $section_id ),
            array( 'status' => 404 )
        );
    }
    
    // Get components for this section
    $components = $this->component_registry->get_components_by_context( $context )
        ->filter( function ( $component ) use ( $section_id ) {
            return isset( $component['parent'] ) && $component['parent'] === $section_id;
        } );
    
    // Get fields for this context
    $fields = $this->field_registry->get_fields_by_context( $context );
    
    // Load existing meta values if object_id provided
    if ( $object_id > 0 ) {
        $fields = $fields->map( function ( $field ) use ( $context, $object_id ) {
            $field['value'] = $this->get_meta_value( $context, $object_id, $field['id'] );
            return $field;
        } );
    }
    
    $response = array(
        'section' => array_merge( array( 'id' => $section_id ), $section ),
        'components' => $components->values()->toArray(),
        'fields' => $fields->toArray(),
    );
    
    $response = apply_filters( 'spider_boxes_metabox_structure', $response, $section_id, $context, $object_id );
    
    return new WP_REST_Response( $response, 200 );
}
```

**Response Example:**

```json
{
  "section": {
    "id": "example_section",
    "title": "Post Details & Settings",
    "type": "section",
    "context": "post"
  },
  "components": [
    {
      "id": "example_tabs",
      "type": "tabs",
      "parent": "example_section",
      "title": "Settings Tabs"
    },
    {
      "id": "general_tab",
      "type": "tab",
      "parent": "example_tabs",
      "title": "General"
    },
    {
      "id": "seo_tab",
      "type": "tab",
      "parent": "example_tabs",
      "title": "SEO"
    }
  ],
  "fields": {
    "example_subtitle": {
      "id": "example_subtitle",
      "type": "text",
      "parent": "general_tab",
      "title": "Post Subtitle",
      "value": "",
      "context": "post"
    },
    "example_meta_title": {
      "id": "example_meta_title",
      "type": "text",
      "parent": "seo_tab",
      "title": "Meta Title",
      "value": "",
      "context": "post"
    }
  }
}
```

---

### Step 9: Initialize TanStack Form

**Code Path:**
1. Structure data received
2. Form initialized with field values as defaults
3. `onSubmit` handler configured

**File:** `src/components/MetaboxApp.tsx`

```typescript
const form = useForm({
  defaultValues: structureData?.fields
    ? Object.fromEntries(
        Object.entries(structureData.fields).map(([id, field]) => [
          id,
          field.value || "",
        ])
      )
    : {},
  onSubmit: async ({ value }) => {
    saveMutation.mutate(value);
  },
});
```

---

### Step 10: Recursive Component Rendering

**Code Path:**
1. MetaboxApp loops through components
2. Identifies component type (tabs, accordion, row)
3. Renders appropriate wrapper
4. Recursively finds child components/fields by parent ID
5. Each field passed to `DynamicFieldRenderer`

**File:** `src/components/MetaboxApp.tsx`

```typescript
// Helper functions
const getFieldsByParent = (parentId: string): DynamicField[] => {
  return Object.values(fields).filter((field) => field.parent === parentId);
};

const getComponentsByParent = (parentId: string, type?: string): Component[] => {
  return components
    .filter((comp) => comp.parent === parentId)
    .filter((comp) => !type || comp.type === type)
    .sort((a, b) => (a.order || 0) - (b.order || 0));
};

// Render tabs component
const renderTabsComponent = (tabsComp: Component) => {
  const tabs = getComponentsByParent(tabsComp.id, "tab");
  
  return (
    <Tabs defaultValue={tabs[0]?.id || ""}>
      <TabsList>
        {tabs.map((tab) => (
          <TabsTrigger key={tab.id} value={tab.id}>
            {tab.title}
          </TabsTrigger>
        ))}
      </TabsList>

      {tabs.map((tab) => (
        <TabsContent key={tab.id} value={tab.id}>
          {/* Render nested components */}
          {getComponentsByParent(tab.id).map((nestedComp) =>
            renderComponent(nestedComp)
          )}
          
          {/* Render direct fields */}
          {getFieldsByParent(tab.id).map((field) => (
            <DynamicFieldRenderer
              key={field.id}
              field={field}
              formApi={form}
            />
          ))}
        </TabsContent>
      ))}
    </Tabs>
  );
};

// Main render
return (
  <div>
    {getComponentsByParent(section.id).map((component) =>
      renderComponent(component)
    )}
  </div>
);
```

---

### Step 11: Dynamic Field Rendering

**Code Path:**
1. `DynamicFieldRenderer` receives field config and form API
2. Creates TanStack Form field
3. Renders appropriate input based on field type
4. Handles validation, onChange events

**File:** `src/components/DynamicFieldRenderer.tsx`

```typescript
export const DynamicFieldRenderer: React.FC<Props> = ({ field, formApi }) => {
  return (
    <formApi.Field
      name={field.id}
      validators={{
        onChange: ({ value }) => {
          if (field.required && !value) {
            return "This field is required";
          }
          return undefined;
        },
      }}
    >
      {(fieldApi) => {
        switch (field.type) {
          case "text":
            return (
              <div>
                <Label>{field.title}</Label>
                <Input
                  value={fieldApi.state.value || ""}
                  onChange={(e) => fieldApi.handleChange(e.target.value)}
                />
              </div>
            );
          
          case "select":
            return (
              <Select
                value={fieldApi.state.value}
                onValueChange={fieldApi.handleChange}
                options={field.options}
              />
            );
          
          // ... other field types
        }
      }}
    </formApi.Field>
  );
};
```

---

### Step 12: User Interaction

**User Actions:**
1. User types in fields
2. `onChange` events fire
3. TanStack Form updates state
4. Validation runs automatically
5. UI re-renders with new values

**Example Flow:**
```
User types "My Subtitle" 
  ↓
onChange → fieldApi.handleChange("My Subtitle")
  ↓
Validation runs (required check)
  ↓
Form state: { example_subtitle: "My Subtitle" }
  ↓
Component re-renders with new value
```

---

### Step 13: Form Submission

**Code Path:**
1. User clicks "Save Changes"
2. Form submit handler triggered
3. TanStack Form validates all fields
4. `saveMutation` executes with form values
5. POST request to `/metabox/save`

**File:** `src/components/MetaboxApp.tsx`

```typescript
const saveMutation = useMutation({
  mutationFn: (values: Record<string, any>) =>
    post(`/metabox/save`, {
      section_id: sectionId,
      context,
      object_id: objectId,
      fields: values,
    }),
  onSuccess: (response) => {
    setSaveStatus(response.message);
    queryClient.invalidateQueries({
      queryKey: ["metabox-structure", sectionId, context, objectId],
    });
  },
});

<form onSubmit={(e) => {
  e.preventDefault();
  form.handleSubmit();
}}>
  {/* ... fields ... */}
  <Button type="submit" disabled={saveMutation.isPending}>
    {saveMutation.isPending ? "Saving..." : "Save Changes"}
  </Button>
</form>
```

**POST Request:**
```json
POST /wp-json/spider-boxes/v1/metabox/save
{
  "section_id": "example_section",
  "context": "post",
  "object_id": 123,
  "fields": {
    "example_subtitle": "My Subtitle",
    "example_meta_title": "SEO Title"
  }
}
```

---

### Step 14: Save to WordPress Meta

**Code Path:**
1. `MetaboxController::save_meta()` receives POST
2. Validates context and object_id
3. Validates each field is registered
4. Applies `spider_boxes_before_save_field` filter
5. Calls appropriate meta function based on context
6. Fires `spider_boxes_after_save_field` action
7. Returns success response

**File:** `includes/API/Controllers/MetaboxController.php`

```php
public function save_meta( $request ) {
    $context = $request->get_param( 'context' );
    $object_id = $request->get_param( 'object_id' );
    $fields = $request->get_param( 'fields' );
    
    // Validate
    if ( ! $this->object_exists( $context, $object_id ) ) {
        return new WP_Error( 'object_not_found', '...', array( 'status' => 404 ) );
    }
    
    $registered_fields = $this->field_registry->get_fields_by_context( $context );
    $saved_fields = array();
    
    foreach ( $fields as $field_id => $value ) {
        $field = $registered_fields->get( $field_id );
        
        if ( ! $field ) {
            continue;
        }
        
        // Filter value
        $value = apply_filters( 'spider_boxes_before_save_field', $value, $field_id, $field, $context, $object_id );
        
        // Save meta
        $result = $this->save_meta_value( $context, $object_id, $field_id, $value );
        
        if ( $result ) {
            $saved_fields[] = $field_id;
            do_action( 'spider_boxes_after_save_field', $field_id, $value, $field, $context, $object_id );
        }
    }
    
    do_action( 'spider_boxes_after_save_metabox', $saved_fields, $section_id, $context, $object_id );
    
    return new WP_REST_Response(
        array(
            'success' => true,
            'saved_fields' => $saved_fields,
            'saved_count' => count( $saved_fields ),
            'message' => sprintf( 'Saved %d field(s) successfully', count( $saved_fields ) ),
        ),
        200
    );
}

private function save_meta_value( $context, $object_id, $meta_key, $value ) {
    switch ( $context ) {
        case 'post':
            return update_post_meta( $object_id, $meta_key, $value );
        case 'comment':
            return update_comment_meta( $object_id, $meta_key, $value );
        case 'term':
            return update_term_meta( $object_id, $meta_key, $value );
    }
}
```

**Database Result:**
```sql
-- wp_postmeta table
INSERT INTO wp_postmeta (post_id, meta_key, meta_value)
VALUES (123, 'example_subtitle', 'My Subtitle')
ON DUPLICATE KEY UPDATE meta_value = 'My Subtitle';

INSERT INTO wp_postmeta (post_id, meta_key, meta_value)
VALUES (123, 'example_meta_title', 'SEO Title')
ON DUPLICATE KEY UPDATE meta_value = 'SEO Title';
```

---

## 🎯 Key Points

### 1. Universal System

**One controller, one component, infinite possibilities:**
- ✅ `MetaboxController` handles ALL sections
- ✅ `MetaboxApp` renders ANY structure
- ✅ Just register in PHP, React does the rest

### 2. Data Flow

```
PHP Registry → REST API → React Query → MetaboxApp → DynamicFieldRenderer → User Input → Form State → Save Mutation → REST API → update_post_meta()
```

### 3. Zero React Coding

Adding a new metabox:

```php
// 1. Register structure
$section_registry->register_section('product_options', [...]);
$field_registry->register_field('sku', [...]);

// 2. Add div
<div id="app" data-section-id="product_options" data-context="post" data-object-id="<?= $id ?>"></div>

// 3. Done! MetaboxApp renders it automatically
```

### 4. Extensibility

**PHP Hooks:**
- `spider_boxes_metabox_structure` - Modify structure
- `spider_boxes_before_save_field` - Validate value
- `spider_boxes_after_save_field` - Post-save actions
- `spider_boxes_after_save_metabox` - Bulk processing

**Example:**
```php
add_filter('spider_boxes_before_save_field', function($value, $field_id, $field) {
    if ($field['type'] === 'text') {
        return sanitize_text_field($value);
    }
    return $value;
}, 10, 3);
```

---

## 📚 Summary

1. **User enables** example metabox in settings
2. **Plugin initializes** registries via DI
3. **ExampleMetabox registers** structure (section → components → fields)
4. **REST API exposes** generic `/metabox/structure` and `/metabox/save` endpoints
5. **Admin page renders** div with `data-section-id` attribute
6. **React loads** and reads section_id from DOM
7. **TanStack Query fetches** structure from REST API
8. **MetaboxApp recursively renders** components and fields
9. **DynamicFieldRenderer** creates inputs for each field type
10. **User fills** form, TanStack Form manages state
11. **User clicks save** → POST to REST API
12. **Controller saves** to WordPress meta tables
13. **Success response** → UI updates

**The entire workflow is configuration-driven!** No hardcoded React components needed for each metabox.

---

**Related Documentation:**
- **REACT_METABOX_GENERATION.md** - Usage examples and patterns
- **UNIVERSAL_METABOX_SUMMARY.md** - Quick reference
- **README.md** - Complete framework documentation
