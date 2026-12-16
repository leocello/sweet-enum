---
paths:
  - "src/**/*.php"
  - "README.md"
  - "resources/boost/**"
---

# Public API changes

The public surface: `SweetEnum` trait methods, `SweetEnumContract` constants, `SweetCase` constructor params, `SweetCaseClass`, `SweetFields` and `SweetOrder` cases, `SweetEnumCollection`, `Casts\AsSweetEnumCollection`, array access on cases.

When changing it:

1. Add/adjust tests in `tests/`.
2. Update `README.md`.
3. Update `resources/boost/skills/sweet-enum-development/SKILL.md` (consumer skill) so examples stay consistent with the code.
4. Breaking changes need a major release: deprecate first (`@deprecated - please use ...`), remove in the next major, and document it in `UPGRADE.md`.
5. Declare every new public trait method in `SweetEnumContract` too (with its PHPDoc generics); a test fails otherwise.
6. Avoid generic new trait method names (`get`, `value`, `label`, ...): real methods win over `__call`, so they would shadow user-defined `#[SweetCase(...)]` custom properties.
