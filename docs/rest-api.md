# REST API

Base: `/wp-json/spider-boxes/v1`

Send `X-WP-Nonce` with a `wp_rest` nonce. Successful responses:

```json
{ "success": true, "data": {}, "message": "optional" }
```

Errors use standard WordPress REST error objects.

## Resources

| Method | Route | Notes |
| --- | --- | --- |
| GET/POST | `/fields` | POST needs `title` and `type`. Id is assigned by the database. |
| GET/PUT/DELETE | `/fields/{id}` | `{id}` may be numeric or a slug |
| GET/POST | `/field-types` | Combined registry + database |
| GET/PUT/DELETE | `/field-types/{type}` | Lookup by type slug or numeric id |
| GET | `/field-types/{type}/config` | `{ field_type, config_fields }` |
| GET/POST | `/components` | POST may include `section_id`; layout types get default children |
| GET | `/component-types` and `/component-types/{type}/config` | |
| GET/POST | `/sections` | POST needs `title` |
| GET/PUT/DELETE | `/sections/{id}` | GET includes the tree |
| GET/PUT | `/sections/{id}/tree` | Builder load/save |
| GET | `/section-types` and `/section-types/{type}/config` | |
| GET/POST | `/field-value` | Requires object edit capability |
| GET/POST | `/reviews` | WooCommerce only |
| GET/PATCH/DELETE | `/reviews/{id}` | Status values: `approved`, `hold`, `spam`, `trash` |
| GET | `/reviews/fields` | `{ fields: { ... } }` |
| GET | `/products` | `{ products, total, pages }` |

## Tree save body

```json
{
  "nodes": [
    { "kind": "field", "type": "text", "title": "Headline", "slug": "headline" },
    {
      "kind": "component",
      "type": "row",
      "title": "Hero",
      "children": [
        {
          "kind": "component",
          "type": "column",
          "title": "Left",
          "width": "6/12",
          "fields": [
            { "kind": "field", "type": "textarea", "title": "Copy", "slug": "copy" }
          ]
        }
      ]
    }
  ]
}
```

Admin list/create/update/delete routes require `manage_options`.
