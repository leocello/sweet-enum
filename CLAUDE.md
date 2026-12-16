# SweetEnum (`leocello/sweet-enum`)

PHP 8.1+ library (no runtime dependencies) that adds "properties" to backed enums via the `#[SweetCase]` attribute, per-case classes (`SweetCaseClass`), computed fields and collection-style helpers. Dev tooling: Pest 2 + Laravel Pint.

## Commands

```shell
composer install
composer test    # pest
composer lint    # pint (run before every commit)
composer analyse # phpstan (level 8)
vendor/bin/pest --filter "name"   # single test
```

## Layout

- `src/SweetEnum.php` — the trait; ALL behavior lives here (accessors, `toArray`, `getCases*`, `map/reduce/foreach/filter/find/sort`, `__call`).
- `src/SweetEnumContract.php` — interface (extends `BackedEnum`, `ArrayAccess`): `DEFAULT`, `DEFAULT_CASE_CLASS`, and every public method of the trait (a test checks none is missing).
- `src/SweetCase.php` — attribute (`caseClass`, `title`, `isOn`, `...$custom`).
- `src/SweetCaseClass.php` — abstract base for per-case classes (receives the case as `$this->case`).
- `src/SweetFields.php` — enum of `toArray()` field presets (`Original`, `Basic`, `BasicWithStatus`, `Sweet`, `Full`).
- `src/SweetOrder.php` — enum of ordering options (`Enum`, `Given`) for `getCasesFromIds()` / `getIdsFromCases()`.
- `src/SweetEnumCollection.php` — Laravel `Collection` of cases (optional `illuminate/collections`), returned by `collect()`.
- `src/Casts/AsSweetEnumCollection.php` — Eloquent cast (optional `illuminate/database`): JSON array of IDs ↔ `SweetEnumCollection`.
- `examples/` — sample enums (`Animal`, `Color`, `Status`, `Size` (int-backed, edge cases), `Plan` (all inactive)), autoloaded as `Leocello\SweetEnum\Examples\`; used as fixtures by tests.
- `tests/Feature`, `tests/Unit` — Pest tests; `tests/Fixtures` — Eloquent model for the cast; `tests/smoke.php` — dependency-free checks (CI on PHP 8.1, no Laravel installed).
- `resources/boost/skills/sweet-enum-development/SKILL.md` — **consumer-facing** Laravel Boost skill shipped with the package. Not for contributors; keep it accurate to the public API.
- `.claude/` — contributor guidance (rules, skills, commands) for this repo.

## Key design facts

- Properties are read through `__call`: case-class method first, then `#[SweetCase]` custom value, then computed field, else `null` (or the default; `strict: true` throws).
- Attribute/custom data is cached in function-level `static` variables inside the trait's static methods (one cache per using enum). Don't replace with instance state — enums can't hold it.
- `toArray()` accepts `SweetFields|array` (the `FIELDS_*` string constants were removed in 1.0).
- IDs are `string|int` (the backed value as is): never cast them to string.
- Case class instances and method reflection are cached in function-level `static` variables (`getClassInstance()`, `sweetMethodInfo()`).
- `isOn: false` hides a case from `getCases()`, `getCasesInfo()`, `map`, `reduce`, `foreach`, `filter`, `find`, `sort`, `getRandomCase` unless `$onlyActive = false`. `getCasesFromIds()` always includes them (explicit IDs).

## Conventions

- Follow `.claude/rules/` (php-style, testing, public-api).
- Keep the package dependency-free at runtime: Laravel packages stay in `suggest`/`require-dev` only, and code using them must not load before checking they exist (see `collect()`); PHP `^8.1` syntax only (no 8.2+ features such as readonly classes, DNF types, standalone `true`).
- Public API changes must be reflected in `README.md` and the Boost skill, with tests added.
- Commit messages: short imperative summary; PR number suffix `(#N)` when applicable.
