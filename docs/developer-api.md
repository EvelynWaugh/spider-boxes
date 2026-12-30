# Developer API

## Container

```php
$plugin = spider_boxes();
$tree   = $plugin->get( \SpiderBoxes\Core\TreeService::class );
```

## Register types and instances

```php
add_action( 'spider_boxes_register_field_types', function ( $registry ) {
	$registry->register_field_type( 'color', array(
		'class_name' => 'SpiderBoxes\\Fields\\TextField',
		'supports'   => array( 'placeholder' ),
	) );
} );

spider_boxes_register_field( 'contact_email', array(
	'type'    => 'text',
	'title'   => 'Email',
	'context' => 'review',
) );

spider_boxes_register_section( 'author_box', array(
	'title'   => 'Author box',
	'context' => 'post',
	'screen'  => 'post',
) );
```

Registry sections are merged with database sections at render time. Database sections are the ones the visual builder edits.

## Filters and actions

- `spider_boxes_init`
- `spider_boxes_register_field_types`
- `spider_boxes_register_fields`
- `spider_boxes_register_component_types`
- `spider_boxes_register_section_types`
- `spider_boxes_register_sections`
- `spider_boxes_field_config_fields`
- `spider_boxes_rest_permissions`
- `spider_boxes_get_all_field_types`

## Read or write a value

```php
$storage = spider_boxes()->get( \SpiderBoxes\Storage\StorageManager::class );
$storage->set( $post_id, 'post', 'headline', 'Hello' );
echo $storage->get( $post_id, 'post', 'headline' );
```
