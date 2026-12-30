# Spider Boxes database

Spider Boxes stores configuration in custom tables and field values in either WordPress meta or `spider_boxes_meta`. Queries go through repositories that use **stellarwp/db**. Result sets are Illuminate collections.

Schema version: `2.0.0` (`spider_boxes_db_version`).

## Tables

All table names use `$wpdb->prefix`.

### `spider_boxes_fields`

| Column | Purpose |
| --- | --- |
| `id` | Auto increment primary key |
| `slug` | Unique meta key / developer handle |
| `type` | Field type slug (`text`, `repeater`, …) |
| `name` | Same value as `slug` for older callers |
| `title` | Admin and front label |
| `description` | Help text |
| `context` | Usage bucket (`default`, `post`, `review`, …) |
| `parent_type` | `section`, `component`, or empty for library fields |
| `parent_id` | Parent section or component id |
| `sort_order` | Order inside the parent |
| `value` | Default value (serialized when needed) |
| `settings` | Extra config: placeholder, options, required, repeater children |
| `is_active` | Soft flag |
| `created_at` / `updated_at` | Timestamps |

### `spider_boxes_components`

Layout nodes. `section_id` attaches the node to a section. `parent_id` is `0` for top-level layout (`row`, `accordion`, `tabs`) and the parent component id for `column`, `pane`, and `tab`.

### `spider_boxes_sections`

A section is a meta box or form. `context` + `screen` decide where it appears. `slug` is unique.

### Type tables

`spider_boxes_field_types`, `spider_boxes_component_types`, and `spider_boxes_section_types` store `type` (unique), `name`, `class_name`, `supports`, `category`, and `sort_order`. Component types also store `parent` and `children`.

Default types are seeded from the PHP registries on boot.

### `spider_boxes_meta`

Used only when Settings → Custom Field Storage is **Custom Database Table**.

Lookup key: `(object_id, object_type, meta_key, context)`.

## Relationships

```
section 1──* component
section 1──* field          (parent_type = section)
component 1──* component    (parent_id)
component 1──* field        (parent_type = component)
field.type → field_types.type
component.type → component_types.type
section.type → section_types.type
field.slug → stored meta key
```

Allowed nesting:

- Section may contain fields, rows, accordions, and tabs
- Row may contain columns only
- Column, pane, and tab may contain fields only
- Accordion may contain panes only
- Tabs may contain tabs only

## Repositories

```php
use SpiderBoxes\Database\DatabaseManager;

$field_repo = DatabaseManager::get_repository( 'field' );
$fields     = $field_repo->search( 'contact' );

// Filter helpers. Keys that start with _ are query options, not columns.
$recent = $field_repo->all( array(
	'context'          => 'post',
	'_order_by'        => 'created_at',
	'_order_direction' => 'DESC',
	'_limit'           => 10,
) );

$field = $field_repo->find_by_id_or_slug( 'hero-title' );
$id    = $field_repo->create( array(
	'slug'  => DatabaseManager::unique_slug( 'field', 'hero-title' ),
	'type'  => 'text',
	'name'  => 'hero-title',
	'title' => 'Hero title',
) );
```

Available repository names: `field`, `field_type`, `component`, `component_type`, `section`, `section_type`, `meta`.

`create()` returns the insert id. `all()` returns an Illuminate collection of arrays.

## stellarwp/db

```php
use StellarWP\DB\DB;

$rows = DB::table( 'spider_boxes_fields' )
	->where( 'parent_type', 'section' )
	->where( 'parent_id', 12 )
	->orderBy( 'sort_order' )
	->getAll( ARRAY_A );

DB::table( 'spider_boxes_fields' )->insert( $data );
$insert_id = DB::last_insert_id();
```

`DB::table( 'spider_boxes_fields' )` automatically prefixes the table.

## Migrations

`DatabaseManager::migrate()` runs `Schema::install()` when the stored version is older than `2.0.0`. `dbDelta()` adds missing columns. Legacy rows without a slug are backfilled as `field-{id}`, `component-{id}`, or `section-{id}`.

## Facade helpers

These remain for older call sites:

```php
DatabaseManager::get_all_fields( 'review' );
DatabaseManager::get_field_config( 'hero-title' );
DatabaseManager::save_meta( $post_id, 'post', 'hero-title', 'Hello' );
DatabaseManager::get_meta( $post_id, 'post', 'hero-title' );
```

Runtime save/load should go through `StorageManager` so the Settings storage choice is honored.
