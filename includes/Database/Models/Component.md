# Component model

Components are layout only. They do not store field values.

| Type | Parent | Children |
| --- | --- | --- |
| `row` | section | `column` |
| `column` | `row` | fields |
| `accordion` | section | `pane` |
| `pane` | `accordion` | fields |
| `tabs` | section | `tab` |
| `tab` | `tabs` | fields |

```php
use SpiderBoxes\Database\Models\Component;
use SpiderBoxes\Core\ComponentFactory;

$row = spider_boxes()->get( ComponentFactory::class )->create_with_defaults(
	'row',
	$section_id,
	array( 'title' => 'Hero row' )
);
// create_with_defaults() also inserts two columns.

$component = Component::from_database( $row );
echo $component->to_config()['title'];
```

## Columns

`slug`, `type`, `title`, `description`, `context`, `section_id`, `parent_id`, `sort_order`, `settings`, `is_active`.

Column width lives in `settings.width` (`6/12`, `auto`, …). Pane collapsed state lives in `settings.collapsed`.

Renderers extend `SpiderBoxes\Components\BaseComponent` and receive `FieldFactory` plus `ComponentFactory` so they can walk children without a service locator.
