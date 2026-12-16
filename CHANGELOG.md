# dev-main

- [CHORE] Alias `dev-main` as `2.0.x-dev`

# v1.0.0

- [FEAT] Add `filter()` to get cases by callback or field value (#16)
- [FEAT] Add `find()` to get the first case by callback or field value (#17)
- [FEAT] Add `sort()` to sort cases by callback or field (#13)
- [FEAT] Add `getCasesFromIds()` to get cases from a list of IDs (#14)
- [FEAT] Add `getIdsFromCases()` to get IDs from a list of cases (#15)
- [FEAT] Add `SweetOrder` enum to order results of `getCasesFromIds()` / `getIdsFromCases()`
- [BREAKING] `reduce()` accepts an initial value as 2nd argument, `$onlyActive` moves to 3rd (#12)
- [BREAKING] New methods shadow custom properties named `filter`, `find`, `sort`, `getCasesFromIds` or `getIdsFromCases`
- [FEAT] Add `SweetEnumCollection` (optional, requires `illuminate/collections`) and `collect()`
- [FEAT] Add `AsSweetEnumCollection` Eloquent cast (optional, requires `illuminate/database`)
- [FEAT] Read-only array access on cases (`$case['title']`), also used by `data_get()`
- [FEAT] `getCasesFromIds()`, `getIdsFromCases()` and `is()` accept any iterable
- [BREAKING] `SweetEnumContract` extends `\ArrayAccess` and `\BackedEnum`, and declares all the trait's public methods
- [BREAKING] Remove deprecated `FIELDS_*` constants (use `SweetFields`)
- [BREAKING] `id()` returns the backed value as is (`int` for int-backed enums)
- [BREAKING] `getClassInstance()` returns one instance per case
- [FIX] Cases without `#[SweetCase]` use default values instead of breaking the enum
- [FIX] Computed fields reading a property missing on a case no longer recurse endlessly
- [FIX] Non-public case class methods no longer shadow custom properties
- [FIX] `getRandomCase()` throws `\InvalidArgumentException` when there are no cases to pick from
- [FIX] `getCasesFromIds()` ignores IDs of the wrong type on int-backed enums
- [FIX] `sort()` compares fields holding enum cases by their value
- [FIX] `is()` throws `\InvalidArgumentException` for values that aren't enum cases
- [FIX] `toArray(['value'])` returns the backed value
- [PERF] Cache case class instances and method reflection
- [DOCS] Document new collection methods in README and Boost skill
- [DOCS] Add contributor guidance (`CLAUDE.md`, `.claude/`)
- [DOCS] Add CHANGELOG and UPGRADE guide ([UPGRADE.md](UPGRADE.md))
- [DOCS] Add requirements to README
- [CHORE] Add CI workflow running Pint and tests on PHP 8.1 to 8.5
- [CHORE] Add dependency-free smoke test for PHP 8.1
- [CHORE] Add PHPStan (level 8) to CI
- [CHORE] Add Packagist keywords and links
- [CHORE] Alias `dev-main` as `1.0.x-dev`
- [CHORE] Update `composer.lock`
- [FIX] Fix Pint style issues

# v0.5.0

- [FEAT] Ship Laravel Boost skill with the package (#11)
- [DOCS] Fix README

# v0.4.0

- [FEAT] Add `SweetFields` enum to set `toArray()` / `getCasesInfo()` fields (#9)
- [DEPRECATION] Deprecate `FIELDS_*` constants in favour of `SweetFields`

# v0.3.0

- [FEAT] Add `FIELDS_SWEET` to get custom and computed fields only (#7)
- [FEAT] Rename field constants to `FIELDS_BASIC`, `FIELDS_BASIC_WITH_STATUS` and `FIELDS_FULL` (#6)
- [DEPRECATION] Deprecate `FIELDS_SWEET_BASIC`, `FIELDS_SWEET_WITH_STATUS` and `FIELDS_SWEET_FULL` (#6)
- [DOCS] Update README

# v0.2.0

- [BREAKING] `SweetCase` takes custom properties as named arguments, with `caseClass` first (#3)
- [BREAKING] Rename `isTypeOf()` to `isA()` (#4)
- [FEAT] Add static `isSameAs()` (#4)
- [FEAT] Add `strict` and `default` arguments when reading properties
- [DOCS] Update README and package description

# v0.1.0

- [FEAT] Add `#[SweetCase]` attribute with `title`, `isOn` and custom properties
- [FEAT] Add `id()`, `name()`, `title()`, `isOn()` and `is()` case methods
- [FEAT] Add `toArray()` and computed fields
- [FEAT] Add `getCases()`, `getCasesInfo()`, `getDefaultCase()` and `getRandomCase()`
- [FEAT] Add `foreach()`, `map()` and `reduce()`
- [FEAT] Add case classes and default case class
- [DOCS] Add README, CONTRIBUTING and LICENSE
- [CHORE] Add Pest tests, Pint and example enums
