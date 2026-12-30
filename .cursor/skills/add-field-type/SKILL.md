---
name: add-field-type
description: Add a Spider Boxes field type, including the PHP renderer, registry entry, config generator supports, React renderer, and tests. Use when the user asks to add a field type or extend field rendering.
---

# Add a field type

1. Create `includes/Fields/{Name}Field.php` extending `BaseField`. Implement `render()`, `sanitize()`, and `get_defaults()` with a stable `type` slug.
2. Register the type in `FieldRegistry::register_default_field_types()` with `class_name` and `supports`.
3. If the type needs extra config inputs, add a `supports` case in `FieldConfigGenerator::support_fields()`.
4. Add a matching case in `src/components/DynamicFieldRenderer.tsx` when the type is used in React forms.
5. Add a sanitize/validate assertion in `tests/Unit/FieldSanitizeTest.php`.
6. Update `docs/fields.md`.
7. Run `vendor/bin/phpunit` and `pnpm build`.
