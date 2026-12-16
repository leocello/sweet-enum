# Upgrading from 0.x to 1.0

Version 1.0 has breaking changes. Most projects only need the first few steps.

## `toArray()` / `getCasesInfo()`: `FIELDS_*` constants removed

The deprecated string constants are gone. Use the `SweetFields` enum (strings now throw a `TypeError`).

```php
// Before
Color::Red->toArray(Color::FIELDS_FULL);
Color::getCasesInfo(Color::FIELDS_BASIC);

// After
Color::Red->toArray(SweetFields::Full);
Color::getCasesInfo(SweetFields::Basic);
```

| Removed constant | Use |
|---|---|
| `FIELDS_ORIGINAL` | `SweetFields::Original` |
| `FIELDS_BASIC`, `FIELDS_SWEET_BASIC` | `SweetFields::Basic` |
| `FIELDS_BASIC_WITH_STATUS`, `FIELDS_SWEET_WITH_STATUS` | `SweetFields::BasicWithStatus` |
| `FIELDS_SWEET` | `SweetFields::Sweet` |
| `FIELDS_FULL`, `FIELDS_SWEET_FULL` | `SweetFields::Full` |

## `reduce()`: initial value is the 2nd argument

`$onlyActive` moved from 2nd to 3rd argument. A call passing it positionally now passes it as the initial value, silently.

```php
// Before
Color::reduce($callback, false);

// After
Color::reduce($callback, onlyActive: false);
Color::reduce($callback, [], false); // with an initial value
```

## Int-backed enums: `id()` returns an `int`

`id()` returns the backed value as is, so it's an `int` for int-backed enums (it was a numeric string). This also applies to `toArray()` / `getCasesInfo()` (`'id'`), `getIdsFromCases()`, and the keys of `map()` / `getCasesInfo()`.

```php
Size::Small->id(); // Before: '1'    After: 1
```

String-backed enums are not affected.

## New methods may shadow custom properties

Real methods win over custom properties, so a `#[SweetCase]` property with one of these names is no longer reachable as `$case->name()`:

`filter`, `find`, `sort`, `getCasesFromIds`, `getIdsFromCases`, `collect`, `offsetExists`, `offsetGet`, `offsetSet`, `offsetUnset`

Rename the property (e.g. `sort` → `sortOrder`), or read it with array access: `$case['sort']` (methods are only used there when they take no required arguments).

## `getRandomCase()` throws when there are no cases

It throws an `\InvalidArgumentException` when there are no cases to pick from (e.g. all cases inactive), instead of failing with a warning and a `TypeError`.

## `SweetEnumContract` extends `\BackedEnum` and `\ArrayAccess`

- Only backed enums can implement it (pure enums never worked with SweetEnum).
- It declares all the methods of the `SweetEnum` trait. Enums overriding one of them must keep a compatible signature (PHP throws a fatal error otherwise; it was silently allowed before).
- Cases are read-only `ArrayAccess` (`$case['title']`). An enum implementing `ArrayAccess` itself will conflict with the trait's methods.

## Case class instances are reused

`getClassInstance()` returns the same instance for a case every time (it created a new one on each call). Case classes keeping state in properties now share it between calls.

## Behaviour fixes you may notice

- Cases without `#[SweetCase]` use default values (they broke the whole enum).
- Non-public case class methods no longer shadow custom properties.
- `is()` throws an `\InvalidArgumentException` for values that aren't enum cases.
- `toArray(['value'])` returns the backed value (it returned `null`).
