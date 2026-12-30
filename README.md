# Spider Boxes

Spider Boxes is a WordPress meta-box library and admin builder. You compose **sections** from layout **components** (rows, columns, accordions, tabs) and **fields**, then attach those sections to posts, terms, users, comments, or a settings screen.

Requires PHP 8.3+, WordPress 6.0+, and Composer. WooCommerce is optional and only needed for the reviews screens.

## Install

```bash
composer install
pnpm install
pnpm build
```

Activate **Spider Boxes** in wp-admin. On activation the plugin creates custom tables and seeds the default field, component, and section types.

If Composer dependencies are missing, wp-admin shows a notice asking you to run `composer install`.

## What you can do

| Goal | Where |
| --- | --- |
| Build a meta box visually | **Spider Boxes → Sections → New section → Open builder** |
| Keep reusable fields | **Spider Boxes → Fields** |
| Inspect registered types | **Spider Boxes → Types** |
| Moderate WooCommerce reviews | **Spider Boxes → Product Reviews** |
| Choose value storage | **Spider Boxes → Settings** |

### Builder workflow

1. Create a section. Set **context** (`post`, `term`, `user`, `comment`, `settings`) and **screen** (`post`, `page`, `product`, a taxonomy slug, `user`, `comment`, or `settings`).
2. Add a **row**, **accordion**, or **tabs**, or drop fields directly on the section.
3. Put fields in a **column**, **pane**, or **tab**. Fields cannot sit directly on a row, accordion, or tabs container.
4. Save the layout.
5. Open the matching WordPress edit screen. The section renders as a meta box. Saving the object stores each field by its slug.

## Architecture

```
Section (screen + context)
  ├── Field
  └── Component
        ├── Row → Column → Field
        ├── Accordion → Pane → Field
        └── Tabs → Tab → Field
```

- Numeric `id` is the database primary key.
- Unique `slug` is the meta key and developer handle.
- Type catalogs live in registries (Illuminate collections) and merge with database rows.
- Queries go through repositories that use [stellarwp/db](https://github.com/stellarwp/db).
- Field values use WordPress meta by default, or `wp_spider_boxes_meta` when Settings → Custom Field Storage is **Custom Database Table**.

## PHP registration API

```php
add_action( 'spider_boxes_register_field_types', function ( $registry ) {
	$registry->register_field_type( 'sku', array(
		'class_name' => 'SpiderBoxes\\Fields\\TextField',
		'supports'   => array( 'placeholder' ),
	) );
} );

spider_boxes_register_section( 'product_details', array(
	'title'   => 'Product details',
	'context' => 'post',
	'screen'  => 'product',
) );
```

Helpers:

- `spider_boxes()`
- `spider_boxes_register_field_type( $type, $config )`
- `spider_boxes_register_field( $id, $args )`
- `spider_boxes_register_component_type( $type, $config )`
- `spider_boxes_register_section_type( $type, $config )`
- `spider_boxes_register_section( $id, $args )`

More examples: [docs/developer-api.md](docs/developer-api.md).

## REST API

Namespace: `/wp-json/spider-boxes/v1`

Every successful response uses:

```json
{ "success": true, "data": {} }
```

Admin CRUD requires `manage_options`. Field-value routes require the capability for the target object (`edit_post`, `edit_term`, and so on).

Important routes:

- `GET/POST /fields`, `GET/PUT/DELETE /fields/{id|slug}`
- `GET /field-types`, `GET /field-types/{type}/config`
- `GET/POST /sections`, `GET/PUT /sections/{id}/tree`
- `GET/POST /field-value`

Full list: [docs/rest-api.md](docs/rest-api.md).

## Storage

**WordPress Meta Tables** writes `postmeta`, `termmeta`, `usermeta`, `commentmeta`, or options for settings sections.

**Custom Database Table** writes `{$prefix}spider_boxes_meta` keyed by object id, object type, meta key, and context.

Existing values are not migrated automatically when you switch the setting.

## Database

Schema version `2.0.0`. Details: [includes/Database/database.md](includes/Database/database.md).

Models:

- [Field](includes/Database/Models/Field.md)
- [Section](includes/Database/Models/Section.md)
- [Component](includes/Database/Models/Component.md)

## Tests

The suite loads this Local WordPress install. On Local, MySQL usually listens on the site port from `sites.json` (this site uses `10004`). `tests/bootstrap.php` sets that port when the CLI default is still `3306`.

```bash
vendor/bin/phpunit
```

Covered areas: schema seed, repositories, field sanitization, tree nesting, REST envelope, storage drivers, and permission checks.

## Frontend build

```bash
pnpm dev      # Vite dev server
pnpm build    # writes assets/dist and *.asset.php
pnpm watch    # rebuild on change
```

Meta-box screens load `assets/js/metabox.js` plus the compiled admin CSS. The React admin loads only on Spider Boxes pages.

## Troubleshooting

| Symptom | Fix |
| --- | --- |
| Composer notice in wp-admin | Run `composer install` in the plugin directory |
| Admin app is blank | Run `pnpm build` and confirm `assets/dist/admin.js` exists |
| Section does not appear on a post | Confirm the section is active and `screen` matches the post type |
| Values do not save | Confirm you can edit the object and that the field slug is unique |
| PHPUnit cannot connect to MySQL | Start the Local site, or set `mysqli.default_port` to the site MySQL port |
| Reviews menu missing | Activate WooCommerce and enable reviews in Settings |

## Documentation map

- [Architecture](docs/architecture.md)
- [Runtime / meta boxes](docs/runtime.md)
- [Fields](docs/fields.md)
- [REST API](docs/rest-api.md)
- [Developer API](docs/developer-api.md)
- [Database](includes/Database/database.md)
- [Permissions](includes/API/Middleware/permissions.md)
