---
paths:
  - "src/**/*.php"
  - "examples/**/*.php"
  - "tests/**/*.php"
---

# PHP style

- Formatting is owned by Pint (Laravel preset, no `pint.json`). Run `composer lint`; never hand-format against it.
- Target PHP `^8.1`: no readonly classes, no standalone `true`/`null`/`false` types, no DNF types, no `#[\Override]`.
- Namespaces (PSR-4): `Leocello\SweetEnum` for `src/`, `Leocello\SweetEnum\Examples\...` for `examples/`, `Leocello\SweetEnum\Tests` for tests.
- Keep PHPDoc generics/templates (`@param class-string<...>`, `@return array<int, static>`, `@mixin`) on public methods — IDEs rely on them since properties are resolved via `__call`.
- Throw `\InvalidArgumentException` for invalid input (existing convention).
- Helper methods added to the trait that aren't public API must be `private`/`protected`, and named so they can't collide with user custom properties (every undefined method name is a potential custom property via `__call`).
