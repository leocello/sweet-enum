---
paths:
  - "tests/**/*.php"
  - "examples/**/*.php"
---

# Testing

- Pest 2 syntax: `describe()` + `it()` + `expect()` chains, as in existing tests.
- Feature tests live in `tests/Feature` (one file per behavior area); pure method checks in `tests/Unit`.
- Use the enums in `examples/` as fixtures. If a test needs a new shape, add/extend an example enum rather than declaring enums inline — and check existing tests don't break (case counts, `isOn` filtering).
- Every new/changed public behavior needs tests for: the default path, the `$onlyActive = false` path (if relevant), and the failure path (exceptions / `null` fallbacks).
- Cover both `SweetFields` cases and the deprecated `FIELDS_*` strings when touching `toArray()` / `getCasesInfo()`.
- Optional Laravel features (`SweetEnumCollection`, cast) are tested in Pest; `tests/smoke.php` must keep passing without any Laravel package (add checks there for anything that must work without them).
- Overrides of Laravel `Collection` methods must keep the exact signatures of `illuminate/collections` 10 to 13.
- Run `composer test` and `composer lint` before declaring work done.
