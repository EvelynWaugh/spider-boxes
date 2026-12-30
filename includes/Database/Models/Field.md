# Field model

`SpiderBoxes\Database\Models\Field` wraps one field row or one registry definition. Extra renderer config (`placeholder`, `options`, `required`, repeater `fields`) lives in `settings`. Table columns stay limited to identity, type, parent, and timestamps.

## Create from the database

```php
use SpiderBoxes\Database\DatabaseManager;
use SpiderBoxes\Database\Models\Field;

$row = DatabaseManager::get_repository( 'field' )->find_by_id_or_slug( 'hero-title' );
$field = Field::from_database( $row );

echo $field->title;
echo $field->to_config()['placeholder'];
```

`from_database()` keeps `id`, `slug`, and timestamps. `to_config()` merges settings and uses `slug` as the renderer id.

## Create from the registry

Registry fields are defined in PHP. They can render and validate, but they do not persist.

```php
$field = Field::from_registry( 'contact_email', array(
	'type'        => 'text',
	'title'       => 'Contact email',
	'placeholder' => 'Enter email...',
	'required'    => true,
	'context'     => 'contact_form',
) );

$field->is_registry_field(); // true
$field->save();              // false

$db_copy = $field->create_database_copy();
$db_copy->save();
```

## Persist an admin-created field

```php
$field = Field::create( array(
	'slug'     => 'hero-title',
	'name'     => 'hero-title',
	'type'     => 'text',
	'title'    => 'Hero title',
	'settings' => array( 'placeholder' => 'Title', 'required' => true ),
) );

$field->save();   // inserts or updates through FieldRepository
$field->delete();
```

`save()` fills `slug` from `name` when needed. Unique slugs are enforced by the table and by `DatabaseManager::unique_slug()`.

## Render and validate

Field classes are constructed as `new $class( $id, $config )`.

```php
$instance = $field->get_field_instance();
echo $instance->render( $current_value );

$clean = $field->get_validated_value( $_POST['spider_boxes']['hero-title'] ?? '' );
if ( is_wp_error( $clean ) ) {
	// handle validation error
}
```

`supports( 'placeholder' )` reads the field type registry.

## Repeater children

```php
$repeater = Field::from_registry( 'items', array(
	'type'   => 'repeater',
	'title'  => 'Items',
	'fields' => array(
		array(
			'type'  => 'text',
			'title' => 'Item title',
			'slug'  => 'item_title',
		),
		array(
			'type'       => 'media',
			'title'      => 'Item image',
			'slug'       => 'item_image',
			'mime_types' => array( 'image/jpeg', 'image/png' ),
		),
	),
) );

foreach ( $repeater->get_child_fields() as $child ) {
	echo $child->get_attribute( 'title' );
}
```

`from_registry()` copies non-column keys into `settings`, so `fields` survives hydration.

## Registry vs database

| Source | `is_registry_field()` | `save()` | Typical id |
| --- | --- | --- | --- |
| PHP registry | true | no-op / false | string slug |
| Admin / REST | false | writes `spider_boxes_fields` | numeric id + slug |

Runtime meta boxes load database fields from the section tree. Registry fields are for developer-defined catalogs and review defaults.
