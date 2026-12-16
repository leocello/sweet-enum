# SweetEnum

**SweetEnum** is a package that will make your backed enums sweet. It allows you to add custom properties using PHP Attributes and functionality to backed enums in a very sweet way.

Also it comes with a range of methods to work with enums as collections, and allows you to define classes for specific case functionalities.

---

## Requirements

- PHP 8.1 or higher
- Backed enums (`string` or `int`)
- Optional: `illuminate/collections` `^10.0` to `^13.0` for [collections](#collections-optional), and `illuminate/database` `^11.0` to `^13.0` for the [Eloquent cast](#eloquent-cast-assweetenumcollection)

Upgrading from 0.x? See [UPGRADE.md](UPGRADE.md).

## Installation

To install **SweetEnum** to your PHP project, just run:  
```shell
composer require leocello/sweet-enum
```

It has no runtime dependencies. To use [collections](#collections-optional) and the Eloquent cast, also install `illuminate/collections` (already included in Laravel projects).
---

## Usage

### SweetEnum basic structure

`SweetEnum` will allow you by using `PHP Attributes` to define into your enums custom properties and functionality for each case without the necessity to manually iterate or `match()` all of them, what makes your enums look very sweet.

Also, it provides some cool methods to allow you to iterate among the cases as if it was a collection to help your whole application's code readability.

To make it happen, it requires the enum to implement the interface `SweetEnumContract` and use the trait `SweetEnum`. Also, for each case, you can add the attribute `SweetCase` with its properties (a case without it uses the default values). This is how a simple `SweetEnum` with a custom property looks like:

```php
use Leocello\SweetEnum\SweetCase;
use Leocello\SweetEnum\SweetEnum;
use Leocello\SweetEnum\SweetEnumContract;

enum Status: string implements SweetEnumContract
{
    use SweetEnum;
    
    #[SweetCase(
        title: 'Active',
        color: 'green',
    )]
    case Active = 'active';

    #[SweetCase(
        title: 'Inactive',
        color: 'red',
    )]
    case Inactive = 'inactive';
}
```

This already allows you to use the cool stuff `SweetEnum` provides. Note that all cases have a named argument `title` and a custom argument named `color`. Also, you can pass another argument `isOn` that will determine if that options is currently active (what is very useful to maintain functionality for legacy data) and a case class, what will be explained further in this document.

To access any property, including the custom ones, you just use them as a method to your enum case. For example:

```php
echo Status::Active->title(); // Will print: Active
echo Status::Inactive->color(); // Will print: red
```

If a property doesn't exist with that name then `null` will be returned by default. Optionally you can pass a default value to the method, that argument can be named as `default` or just be the first argument passed to method. Or if you want to force only existing properties and throw an exception in case it doesn't exist, you can pass a named argument called `strict` as `true`, so an exception will be thrown in case you call an invalid attribute. For example:

```php
Status::Active->hi(); // Will return `null`;
Status::Active->hi('Hello'); // Will return `"Hello"`;
Status::Active->hi(default: 'Hello!'); // Will return `"Hello!"`;
Status::Active->hi(strict: true); // Will throw an exception
```

### Default case

A constant named `DEFAULT` may be defined with the value of one of the cases of the enum. If no default case is defined, then the first case of the enum will be considered default.

Example:

```php
public const DEFAULT = self::Active;
```

### Some case methods

#### `->isA(class-string<SweetEnumContract> $type): bool`:

It returns if the case is of enum type given. The parameter is a `string-class` so it is pretty exception safe if a string is passed.

Example:

```php
$status = Status::Active;

...

if ($status->isA(Status::class)) {
    // Do something
}

if ($status->isA(Color::class)) {
    // Not gonna happen
}
```

#### `->is(SweetEnumContract|iterable $case): bool`:

It accepts one argument that can be one enum case or a list of enum cases (array, collection or any other iterable). And it returns a `bool` value being `true` if the case is the same (or one of them) passed and `false` if not.

If the case passed is not of the same enum, then an exception (`\InvalidArgumentException`) will be thrown.

Example:

```php
$status = Status::Active;

...

if ($status->is(Status::Inactive)) {
    // Not gonna happen
}

if ($status->is(Color::White)) {
    // Also not gonna happen as it already threw an exception :(
}

if ($status->is(Status::Active)) {
    // Do something
}
```

#### `->toArray(SweetFields|array $fields = SweetFields::Basic): array`:

This method returns the properties of the case as an associative array. It receives one argument that determines the return. It can receive one of the defined fields format or a custom array of strings where each position is a field to be returned in the array.

The possible defined formats are described in the enum `SweetFields`, and they are:

- `SweetFields::Original` to return only the backed enums properties `value` and `name`
- `SweetFields::Basic` to return only the basic properties `id` and `title`
- `SweetFields::BasicWithStatus` to return only the basic properties `id` and `title` with the addition of `isOn`
- `SweetFields::Sweet` to return the properties `id`, `title` and all the custom defined properties and computed properties.
- `SweetFields::Full` to return all values for that case: `value`, `id`, `name`, `title`, `isOn` and all the custom defined properties, computed properties.

Optionally you can pass an array with all the property names desired, for example: `['title', 'color']`.

Some examples:

```php
Status::Active->toArray(SweetFields::Full);
// Will return:
// [
//     'isOn' => true,
//     'value' => 'active',
//     'id' => 'active',
//     'name' => 'Active',
//     'title' => 'Active',
//     'color' => 'green',
// ]

Status::Active->toArray(['id', 'color']);
// Will return:
// [
//     'id' => 'active',
//     'color' => 'green',
// ]

```

### Static enum methods

#### `::isSameAs(string $enumClass): bool`

It returns if the enum class is the same as the given. The parameter is a `string-class` so it is pretty exception safe if a string is passed.

#### `::getCases(bool $onlyActive = true): array`

This method is similar to `\BackedEnum` method `::cases()` but it uses the case status to return the options. By default only the active cases (`isOn = true`) will be returned, but if the value of argument `onlyActive` is set as `false` then all cases are returned.

#### `::getCasesInfo(SweetFields|array $fields = SweetFields::Basic, bool $onlyActive = true): array`

This static method returns an array of arrays with all cases information. The information by case is the same result of the method `toArray()`, so it accepts the parameter `$fields` that behaves the same way as it does in `toArray()` where it's determined what info each case will have. Also it accepts the parameter `onlyActive` (by default = `true`), that is used to filter only active cases. For example:

```php
$info = Color::getCasesInfo(SweetFields::Original);

// The variable $info will be an array where each value will be
// an associative array with the keys `value` and `name`
```

#### `::getDefaultCase(): static`

This method returns the default case of the enum. The default case is defined by the constant `DEFAULT`. And if it's not explicitly defined, the first case will be returned as default.

#### `::getRandomCase(bool $onlyActive = true): static`

This method will return one of the cases of the enum randomly. An `\InvalidArgumentException` is thrown if there are no cases to pick from (e.g. all cases are inactive).

#### `::getCasesFromIds(iterable $ids, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): array`

Returns the cases matching the given IDs (array, collection or any other iterable). Unknown IDs are ignored and duplicates are returned only once. Inactive cases are included, since they were asked for explicitly.

The order of the result is controlled by `$orderBy`:

- `SweetOrder::Enum` *(default)*: the order the cases are declared in the enum
- `SweetOrder::Given`: the order of the IDs given
- a field name (for example `'title'`), sorted like in [`::sort()`](#collection-methods)
- a comparison callback `fn ($a, $b): int`, like `usort()`

`$direction` accepts `SORT_ASC` (default) or `SORT_DESC`, and applies to any of the above.

```php
Color::getCasesFromIds(['blue', 'red', 'unknown']);         // [Color::Red, Color::Blue]
Color::getCasesFromIds(['blue', 'red'], SweetOrder::Given); // [Color::Blue, Color::Red]
Color::getCasesFromIds(['white', 'red'], 'hex');            // [Color::Red, Color::White]
```

#### `::getIdsFromCases(iterable $cases, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): array`

The reverse of `::getCasesFromIds()`: returns the IDs of the given cases, with the same ordering options (`SweetOrder::Given` meaning the order of the cases given). Duplicates are returned only once, and an `\InvalidArgumentException` is thrown if a value is not a case of this enum.

```php
Color::getIdsFromCases([Color::Blue, Color::Red]);                    // ['red', 'blue']
Color::getIdsFromCases([Color::Blue, Color::Red], SweetOrder::Given); // ['blue', 'red']
```

### Basic enum "properties"

Because PHP doesn't support custom properties for enums, the values are accessed by methods, but we will call them properties as they will return a defined value.

#### `->id()`:

This is an alias for `MyEnum::MyCase->value`, so it returns a `string` or an `int` depending on the enum's backing type. Int-backed enums are fully supported (IDs keep their type everywhere, and numeric string IDs such as request input are accepted by `getCasesFromIds()`).

#### `->name()`:

This is an alias for `MyEnum::MyCase->name`.

#### `->title()`:

This returns the string value passed to argument `title`. By default if not described it uses the enum's name (so `MyEnum::MyCase->title()` would return the same as `MyEnum::MyCase->name`).

#### `->isOn()`:

This returns the boolean value passed to argument `isOn`. By default if not described it returns `true`.

#### Array access

Any property can also be read with array syntax: basic, custom and computed properties, and public methods without required parameters (from the enum or its case class). Static methods are skipped, so a custom property named like one of the static methods (e.g. `sort`) can still be read as `$case['sort']`. Missing properties return `null`, and cases are read-only (setting or unsetting throws a `\LogicException`).

```php
Color::Red['title']; // 'Red color'
Color::Red['hex'];   // '#FF0000'
Color::Red['rgb'];   // [255, 0, 0]
isset(Color::Red['unknown']); // false
```

This also makes Laravel's `data_get()` work with SweetEnum properties (e.g. `data_get($model, 'status.title')`).

### Custom defined "properties"

The custom properties are defined named arguments to each case. The properties then are accessed by calling a method with the same name as the key used for that value.

For example:

```php
...

#[SweetCase(
    color: 'green',
)]
case Active = 'active';

...

// Accessing the value of color:
echo Status::Active->color();
```

### Computed "properties"

There are some cases where values need to be calculated. In those cases, you may just implement a normal method with a match among all options or apply the needed logic to return the data. But that method won't be seen by the methods `toArray()` or some collection static methods. So for that you may implement the protected method `getComputedFields()` that returns an array with all computed values for your enum cases. For example:

```php
// As you can access your computed value as the other
// "property" methods, then it doesn't need to be public
protected function getRgb(): array
{
    return sscanf($this->hex(), '#%02x%02x%02x');
}

protected function getComputedFields(): array
{
    return [
        'rgb' => $this->getRgb(),
    ];
}
```

In this case the method `rgb()` can be used to access the color as RGB. Also the value of `rgb` will be available on method `toArray()` or other collection static methods.

### Case classes

Some times your project requires some enums with a lot of logic and methods and values. With that, the readability of the code decreases. To reduce the amount of code in the enum itself, you may want to create a separate class to implement the functionality for each case separately.

To do it you may create one class for each enum case and pass it to the related case via the argument `caseClass`. Those case classes must inherit from `SweetCaseClass`. In that case all public methods implemented in those case classes can be accessed from the enum case directly.

Example:

```php
// This is part of the implementation of enum Animal
...

#[SweetCase(
    caseClass: AnimalCatCaseClass::class,
    title: 'Cat',
)]
case Cat = 'cat';


// Implementation of class AnimalCatCaseClass
class AnimalCatCaseClass extends SweetCaseClass
{
    public function meow(): string
    {
        return 'Meow!';
    }
}


// Usage
echo Animal::Cat->meow(); // will print "Meow!"
```

Preferentially, you want to create a base class that implements all methods your cases need with a basic implementation. Then for each case you create a specific case where you implement only the differences. This base class inherits from `SweetCaseClass`, and each case class inherits from your base class.

In that case, you can define what is the default case class using the public constant `DEFAULT_CASE_CLASS`. And if a specific case does not have any specific implementation, then it doesn't require a specific case class and all values will already return the implementation from the base class.

For example:

```php
// This is part of the implementation of enum Animal

...
public const DEFAULT_CASE_CLASS = AnimalCaseClass::class;

#[SweetCase(
    caseClass: AnimalCatCaseClass::class,
    title: 'Cat',
)]
case Cat = 'cat';

#[SweetCase(
    title: 'Sheep',
)]
case Sheep = 'sheep';
...


// Implementation of class AnimalCaseClass
class AnimalCaseClass extends SweetCaseClass
{
    public function meow(): string
    {
        return 'Sorry, a '.strtolower($this->case->title()).' cannot meow';
    }
}


// Implementation of class AnimalCatCaseClass
class AnimalCatCaseClass extends AnimalCaseClass
{
    public function meow(): string
    {
        return 'Meow!';
    }
}


// Usage
echo Animal::Cat->meow(); // will print "Meow!"
echo Animal::Sheep->meow(); // will print "Sorry, a sheep cannot meow"
```

If you want to access the values via method `->toArray()` or static method `::getCasesInfo()`, you need to add them to the computed fields. And, internally in the enum you can also access the case class methods using `$this`.

Inside the case classes, you may access the enum case associated by protected immutable property `case` (`$this->case`).

#### Method `hasClass(): bool`

This method returns `true` for a case if there is a case class associated to it or a default case class.

#### Method `getClassName(): ?string`

Returns the full name of the case class associated to the enum case (or the default case class). If there is no default class and the enum case doesn't have a case class associated, `null` will be returned.

#### Method `getClassInstance(): ?SweetCaseClass`

Returns the instance of the case class for an enum case (or the default case class). The same instance is returned every time for a case. If there is no default class and the enum case doesn't have a case class associated, `null` will be returned.

### Collection methods

You can use `SweetEnum` cases as a collection (that is sweet). So some methods can be used for that.

Method available:

- `foreach(\Closure $callback, bool $onlyActive = true): void`
- `map(\Closure $callback, bool $onlyActive = true): array` - returns an array keyed by case ID
- `reduce(\Closure $callback, mixed $initial = null, bool $onlyActive = true): mixed` - the callback receives the carried value (starting with `$initial`) and the case
- `filter(\Closure|string $by, mixed $value = null, bool $onlyActive = true): array` - returns the cases for which the callback returns `true`, or whose field `$by` is identical (`===`) to `$value`
- `find(\Closure|string $by, mixed $value = null, bool $onlyActive = true): ?static` - like `filter()` but returns only the first case found, or `null`
- `sort(\Closure|string $by, int $direction = SORT_ASC, bool $onlyActive = true): array` - sorts the cases with a comparison callback (like `usort()`) or by the value of field `$by`; `SORT_DESC` reverses the order (callback included)

When a field name is given, it is read like [array access](#array-access): a basic, custom or computed property, or a public method without required parameters (of the enum or its case class). `'value'` reads the backed value of the case. When sorting by a field holding enum cases, they are compared by their backed value (or name).

```php
$total = Color::reduce(fn (int $count, Color $color) => $count + 1, initial: 0);

Color::filter(fn (Color $color) => str_contains($color->title(), 'color')); // [Color::Red, Color::Green, Color::Blue]
Status::filter('color', 'green');                                            // [Status::Active]

Color::find('hex', '#0000FF');                    // Color::Blue
Color::find('hex', '#FFFF00');                    // null (Yellow is inactive)
Color::find('hex', '#FFFF00', onlyActive: false); // Color::Yellow

Color::sort('title');                             // sorted by title, ascending
Color::sort('hex', SORT_DESC);                    // sorted by hex, descending
Color::sort(fn (Color $a, Color $b) => $a->rgb()[0] <=> $b->rgb()[0]);
```

Since `reduce()`, `filter()` and `find()` take another value as their second argument, prefer the named argument `onlyActive:` with them (for `filter()` and `find()` with a callback, it is the only way).

### Collections (optional)

SweetEnum works with [Laravel collections](https://laravel.com/docs/collections) through the optional package `illuminate/collections` (`^10.0` to `^13.0`), already included in Laravel projects. Without it, everything else keeps working and only the methods below throw a `\LogicException`.

```shell
composer require illuminate/collections
```

#### `::collect(bool $onlyActive = true): SweetEnumCollection`

Returns the cases as a `SweetEnumCollection`, a Laravel `Collection` of cases. As cases support [array access](#array-access), Laravel's field based methods read any SweetEnum property:

```php
Color::collect()->where('hex', '#FF0000');  // red
Color::collect()->firstWhere('hex', '#0000FF'); // Color::Blue
Color::collect()->sortBy('title');
Color::collect()->pluck('hex', 'id');       // ['white' => '#FFFFFF', ...]
Color::collect()->keyBy('id');
Color::collect()->groupBy('isOn');
```

Methods whose result aren't cases anymore (`map()` to other values, `pluck()`, `keys()`, `countBy()`...) return a base `Collection`, like Eloquent collections do.

Equivalents of the array methods:

| Array method | Collection |
|---|---|
| `getCases()` | `collect()` |
| `getCasesInfo($fields)` | `collect()->toInfo($fields)` |
| `foreach($callback)` | `collect()->each($callback)` |
| `map($callback)` | `collect()->keyBy('id')->map($callback)` |
| `reduce($callback, $initial)` | `collect()->reduce($callback, $initial)` |
| `filter($callback)` / `filter('hex', '#FF0000')` | `collect()->filter($callback)` / `collect()->where('hex', '#FF0000')` |
| `find($callback)` / `find('hex', '#FF0000')` | `collect()->first($callback)` / `collect()->firstWhere('hex', '#FF0000')` |
| `sort($callback)` / `sort('title', SORT_DESC)` | `collect()->ordered($callback)` / `collect()->ordered('title', SORT_DESC)` |
| `getCasesFromIds($ids, $orderBy)` | `SweetEnumCollection::fromIds(Color::class, $ids, $orderBy)` |
| `getIdsFromCases($cases)` | `$collection->ids()` |

#### `SweetEnumCollection` methods

On top of all Laravel `Collection` methods:

- `SweetEnumCollection::fromIds(string $enumClass, iterable $ids, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): static` - creates a collection from IDs (same rules as `getCasesFromIds()`)
- `ids(): Collection` - the IDs of the cases
- `toInfo(SweetFields|array $fields = SweetFields::Basic): Collection` - the info of each case keyed by ID (like `getCasesInfo()`)
- `onlyActive(): static` - only the active cases
- `ordered(SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): static` - orders by enum declaration order, current order (`SweetOrder::Given`), comparison callback or field name
- `containsCase(SweetEnumContract|string|int $case): bool` - checks if it contains the case (given as case or ID)

Those methods throw an `\InvalidArgumentException` if the collection holds something other than cases of one SweetEnum.

#### Eloquent cast: `AsSweetEnumCollection`

Casts a model attribute storing a JSON array of IDs into a `SweetEnumCollection` (requires `illuminate/database`, included in Laravel projects):

```php
use Leocello\SweetEnum\Casts\AsSweetEnumCollection;

class Palette extends Model
{
    protected function casts(): array
    {
        return [
            'colors' => AsSweetEnumCollection::of(Color::class),
        ];
    }
}

$palette->colors = [Color::Red, 'blue'];   // stored as ["red","blue"]
$palette->colors;                          // SweetEnumCollection [Color::Red, Color::Blue]
$palette->colors->push(Color::Green);      // saved with the model
$palette->colors->containsCase('red');     // true
```

- The stored order is kept and duplicates are removed
- Accepts a `SweetEnumCollection`, or any iterable of cases and/or IDs; anything else throws an `\InvalidArgumentException`
- IDs that are no longer cases of the enum are ignored when reading (inactive cases are kept)
- `toArray()` / JSON serialization of the model returns the IDs

---

## Contributing

Contributions are more than welcome. Please check the page: [CONTRIBUTING](CONTRIBUTING.md).

---

## License

**SweetEnum** is an open-sourced software licensed under the **[MIT license](https://opensource.org/licenses/MIT)**.
