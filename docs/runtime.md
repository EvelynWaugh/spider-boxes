# Runtime

`MetaBoxManager` turns saved sections into WordPress edit UI.

## Screens

| Context | Screen value | Where it appears | Save hook |
| --- | --- | --- | --- |
| `post` | post type (`post`, `page`, `product`) | `add_meta_box` | `save_post` |
| `term` | taxonomy slug | term add/edit forms | `created_{tax}`, `edited_{tax}` |
| `user` | `user` | profile and user edit | `personal_options_update`, `edit_user_profile_update` |
| `comment` | `comment` | comment edit | `edit_comment` |
| `settings` | `settings` | Spider Boxes → Section Settings | settings form POST |

A section with an empty screen matches every screen in its context.

## Render

1. Load active sections for the current context and screen.
2. `TreeService::build_tree()` hydrates components and fields.
3. Load current values for every field slug through `StorageManager`.
4. `SectionType` or `FormType` walks the tree and asks factories for renderers.
5. Inputs are named `spider_boxes[{slug}]`. Repeaters use `spider_boxes[{slug}][{index}][{child}]`.

## Save

1. Verify `spider_boxes_nonce`.
2. Check the object capability (`edit_post`, `edit_term`, `edit_user`, `edit_comment`, or `manage_options`).
3. Sanitize each field through its field class.
4. Persist by slug using the storage driver from Settings.

Autosaves and missing nonces are ignored.

## Assets

Meta-box screens enqueue media, compiled admin CSS, and `assets/js/metabox.js` for tabs, accordions, media, range, and repeater controls.
