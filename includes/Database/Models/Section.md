# Section model

A section is the meta box or form. It owns the layout tree.

```php
use SpiderBoxes\Database\Models\Section;
use SpiderBoxes\Core\TreeService;

$section = Section::create( array(
	'slug'    => 'product-details',
	'type'    => 'section',
	'title'   => 'Product details',
	'context' => 'post',
	'screen'  => 'product',
) );
$section->save();

$tree = spider_boxes()->get( TreeService::class )->get_tree( $section->id );
```

## Columns

| Column | Purpose |
| --- | --- |
| `slug` | Unique handle |
| `type` | `section` or `form` |
| `title` / `description` | Meta box heading |
| `context` | `post`, `term`, `user`, `comment`, `settings` |
| `screen` | Post type, taxonomy, or screen slug |
| `priority` | `add_meta_box` priority |
| `settings` | Collapsible flags, form action/method |
| `is_active` | Inactive sections are not rendered |

## Tree payload

`GET /sections/{id}/tree` returns the section plus:

- `fields` — fields attached directly to the section
- `components` — top-level layout nodes, each with `children` and `fields`
- `nodes` — the same items in sort order for the builder

`PUT /sections/{id}/tree` replaces the tree. Invalid nesting returns `400`.

```php
spider_boxes()->get( TreeService::class )->save_tree( $section->id, array(
	'nodes' => array(
		array(
			'kind'     => 'component',
			'type'     => 'row',
			'title'    => 'Hero',
			'children' => array(
				array(
					'kind'   => 'component',
					'type'   => 'column',
					'title'  => 'Left',
					'width'  => '6/12',
					'fields' => array(
						array( 'kind' => 'field', 'type' => 'text', 'title' => 'Headline', 'slug' => 'headline' ),
					),
				),
			),
		),
	),
) );
```

See [database.md](../database.md) for table details and [runtime.md](../../../docs/runtime.md) for screen attachment.
