---
name: add-example-enum
description: Create a new example enum (and optional case classes) under examples/ used as a test fixture and documentation sample.
---

# Add an example enum

1. Create `examples/<Name>/<Name>.php`, namespace `Leocello\SweetEnum\Examples\<Name>`.
2. Backed enum, `implements SweetEnumContract`, `use SweetEnum;`, `#[SweetCase(...)]` on every case (leave it off only to cover attribute-less cases, like `Size::Large`).
3. Add `@method <type> <prop>()` PHPDoc for each custom/computed property.
4. Computed values: override `protected function getComputedFields(): array`.
5. Case classes: `examples/<Name>/<Name>CaseClass.php` (extends `SweetCaseClass`), per-case subclasses named `<Name><Case>CaseClass`; wire via `DEFAULT_CASE_CLASS` and `caseClass:`.
6. Reference it from a Pest test; run `composer lint && composer test`.

Model on `examples/Color/Color.php` (custom + computed + `isOn`) and `examples/Animal/` (case classes).
