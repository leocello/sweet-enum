---
name: add-sweet-enum-feature
description: Add or change a feature of the sweet-enum library itself (trait method, SweetCase parameter, SweetFields preset). Use when working inside this repo's src/ directory.
---

# Add a feature to sweet-enum

1. **Read** `src/SweetEnum.php` and the relevant tests in `tests/` first.
2. **Design for the trait**: enum cases can't hold mutable state; use `static` caches like `enumCaseAttributes()` does. Respect the `$onlyActive = true` default on collection-style methods.
3. **Implement** with full PHPDoc (generics, `@param`, `@return`) and `\InvalidArgumentException` on bad input.
4. **If touching `toArray()` / presets**: update the `match` in `toArray()` and the comments in `SweetFields.php`. For new public methods, add a `@method` tag to `SweetEnumContract`.
5. **Test** (Pest, using `examples/` enums): default path, inactive cases, error path.
6. **Docs**: README section + `resources/boost/skills/sweet-enum-development/SKILL.md`.
7. **Verify**: `composer lint && composer test && composer analyse`.

Collection-style methods (`map`, `reduce`, `filter`, `find`, `sort`) honor `$onlyActive`; field-name arguments go through the private `sweetFieldValue()` resolver.
