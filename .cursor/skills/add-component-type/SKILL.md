---
name: add-component-type
description: Add a Spider Boxes layout component type and keep nesting rules, factory defaults, builder UI, and docs aligned. Use when adding rows, columns, tabs, accordions, or a new layout component.
---

# Add a component type

1. Create `includes/Components/{Name}Component.php` extending `BaseComponent`.
2. Register the type in `ComponentRegistry::register_default_component_types()` with `children` and/or `parent`.
3. Update `ComponentRegistry::is_leaf()` if the new type can own fields.
4. Add default children in `ComponentFactory::default_children()` when the type is a container.
5. Update `TreeService` nesting validation if the allowed parent/child map changed.
6. Expose the type in `src/components/builder/SectionBuilder.tsx`.
7. Update `includes/Database/Models/Component.md` and `docs/architecture.md`.
8. Add or extend `tests/Integration/TreeAndStorageTest.php`.
