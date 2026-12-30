# Architecture

Spider Boxes has one composition tree and three layers around it.

1. **Registries** keep type catalogs in Illuminate collections and accept PHP registrations.
2. **Database** persists sections, components, fields, and optional custom meta through stellarwp/db repositories.
3. **Runtime** attaches active sections to WordPress screens, renders the tree, and saves values.

```
Admin builder / REST / PHP API
            │
            ▼
     TreeService + repositories
            │
            ▼
   Section → Component → Field
            │
            ▼
 MetaBoxManager → StorageManager
```

## Bootstrap

`spider-boxes.php` loads Composer, then `spider_boxes()` returns `SpiderBoxes\Plugin`. The plugin:

1. Migrates tables
2. Builds a PHP-DI container
3. Boots registries, admin pages, and meta boxes
4. Seeds default types on `init`

## Rules that keep the tree valid

- A field belongs to a section or a leaf component (`column`, `pane`, `tab`)
- A row cannot own fields directly
- Child layout types cannot sit on a section
- `slug` is unique per resource and is the saved meta key

## Key classes

| Class | Role |
| --- | --- |
| `Plugin` | Container and hooks |
| `TreeService` | Load, validate, and replace a section tree |
| `FieldFactory` / `ComponentFactory` | Instantiate renderers |
| `MetaBoxManager` | Screen attachment and save |
| `StorageManager` | WP meta or custom table |
| REST controllers | `{ success, data }` API for the React admin |
