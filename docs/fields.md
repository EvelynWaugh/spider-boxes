# Fields

## Built-in types

| Type | Notes |
| --- | --- |
| `text` | `sanitize_text_field` |
| `textarea` | `sanitize_textarea_field` |
| `number` | numeric or empty |
| `wysiwyg` | `wp_editor` + `wp_kses_post` |
| `select` / `react-select` | options list; react-select renders a native select that can be enhanced |
| `checkbox` | option group, or a single boolean when options are empty |
| `radio` | single option |
| `switcher` | on/off values, default `1` / `0` |
| `range` | clamped to min/max/step |
| `media` | attachment id or comma-separated ids |
| `datetime` | stored with the configured format; input is `datetime-local` |
| `button` | display only |
| `repeater` | nested fields; values are arrays of rows |

## Config

`GET /field-types/{type}/config` returns `config_fields` generated from the type `supports` list plus base fields (`title`, `slug`, `description`, `required`).

## Adding a type

1. Create a class that extends `BaseField`.
2. Register it on `spider_boxes_register_field_types`.
3. Add a React renderer case if the type should appear in review forms.

See `.cursor/skills/add-field-type/SKILL.md`.
