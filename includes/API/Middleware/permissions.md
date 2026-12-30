# Permissions

Admin configuration routes use `manage_options` through `BaseController::check_permissions()`.

Field-value routes use `PermissionMiddleware::can_edit_object()`:

| `object_type` | Capability |
| --- | --- |
| `post` (default) | `edit_post` for `object_id` |
| `term` | `edit_term` |
| `user` | `edit_user` |
| `comment` | `edit_comment` |
| `settings` | `manage_options` |

```php
register_rest_route(
	'spider-boxes/v1',
	'/field-value',
	array(
		'methods'             => 'POST',
		'callback'            => array( $controller, 'save_field_value' ),
		'permission_callback' => array( PermissionMiddleware::class, 'can_edit_object' ),
	)
);
```

`spider_boxes_rest_permissions` can tighten admin checks. Meta-box saves also verify `spider_boxes_nonce` and the same object capabilities.
