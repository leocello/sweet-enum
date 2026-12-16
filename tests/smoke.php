<?php

/*
 * Dependency-free smoke test of the delivered code (src/ + examples/).
 *
 * Used by CI on PHP versions where the Pest/PHPUnit toolchain can't be installed (e.g. 8.1).
 * Run with: php tests/smoke.php
 */

spl_autoload_register(function (string $class): void {
    $map = [
        'Leocello\\SweetEnum\\Examples\\' => __DIR__.'/../examples/',
        'Leocello\\SweetEnum\\' => __DIR__.'/../src/',
    ];

    foreach ($map as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $dir.str_replace('\\', '/', substr($class, strlen($prefix))).'.php';

            if (is_file($file)) {
                require $file;
            }

            return;
        }
    }
});

use Illuminate\Support\Collection;
use Leocello\SweetEnum\Examples\Animal\Animal;
use Leocello\SweetEnum\Examples\Animal\AnimalCatCaseClass;
use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Plan\Plan;
use Leocello\SweetEnum\Examples\Size\Size;
use Leocello\SweetEnum\Examples\Status\Status;
use Leocello\SweetEnum\SweetEnum;
use Leocello\SweetEnum\SweetEnumContract;
use Leocello\SweetEnum\SweetFields;
use Leocello\SweetEnum\SweetOrder;

$failures = [];
$total = 0;

function check(string $name, callable $test): void
{
    global $failures, $total;

    $total++;

    try {
        if ($test() !== true) {
            $failures[] = $name;
        }
    } catch (Throwable $e) {
        $failures[] = $name.' ('.get_class($e).': '.$e->getMessage().')';
    }
}

function throws(string $class, callable $fn): bool
{
    try {
        $fn();
    } catch (Throwable $e) {
        return $e instanceof $class;
    }

    return false;
}

// Basic backed-enum behaviour
check('value/name still work', fn () => Color::Red->value === 'red' && Color::Red->name === 'Red');

// Properties as methods
check('id/title/isOn', fn () => Color::Blue->id() === 'blue' && Color::Blue->title() === 'Blue color' && Color::Blue->isOn() === true);
check('title falls back to name', fn () => Color::Black->title() === 'Black');
check('isOn false', fn () => Color::Yellow->isOn() === false);
check('custom property', fn () => Color::Blue->hex() === '#0000FF');
check('computed property', fn () => Color::Blue->rgb() === [0, 0, 255]);
check('missing property is null', fn () => Color::Blue->unknown() === null);
check('missing property default', fn () => Color::Blue->unknown('x') === 'x' && Color::Blue->unknown(default: 'y') === 'y');
check('missing property strict throws', fn () => throws(InvalidArgumentException::class, fn () => Color::Blue->unknown(strict: true)));

// Type / comparison helpers
check('isSameAs / isA', fn () => Color::isSameAs(Color::class) && Color::Red->isA(Color::class) && ! Color::Red->isA(Animal::class));
check('is single', fn () => Color::Red->is(Color::Red) && ! Color::Red->is(Color::Blue));
check('is array', fn () => Color::Red->is([Color::Blue, Color::Red]) && ! Color::Red->is([Color::Blue, Color::Green]));
check('is invalid type throws', fn () => throws(InvalidArgumentException::class, fn () => Color::Red->is(Animal::Dog)));

// Cases and defaults
check('getCases only active', fn () => ! in_array(Color::Yellow, Color::getCases(), true) && count(Color::getCases(false)) === count(Color::cases()));
check('default case (constant)', fn () => Color::getDefaultCase() === Color::White);
check('default case (first)', fn () => Animal::getDefaultCase() === Animal::cases()[0]);
check('random case is active', fn () => Color::getRandomCase()->isOn());

// toArray / getCasesInfo
check('toArray basic', fn () => Color::Red->toArray() === ['id' => 'red', 'title' => 'Red color']);
check('toArray original', fn () => Color::Red->toArray(SweetFields::Original) === ['value' => 'red', 'name' => 'Red']);
check('toArray with status', fn () => Color::Yellow->toArray(SweetFields::BasicWithStatus) === ['isOn' => false, 'id' => 'yellow', 'title' => 'Yellow color']);
check('toArray sweet', fn () => Color::Blue->toArray(SweetFields::Sweet) === ['id' => 'blue', 'title' => 'Blue color', 'hex' => '#0000FF', 'rgb' => [0, 0, 255]]);
check('toArray full keys', fn () => array_keys(Color::Blue->toArray(SweetFields::Full)) === ['isOn', 'value', 'id', 'name', 'title', 'hex', 'rgb']);
check('toArray custom fields', fn () => Color::Blue->toArray(['id', 'hex', 'rgb']) === ['id' => 'blue', 'hex' => '#0000FF', 'rgb' => [0, 0, 255]]);
check('toArray empty array throws', fn () => throws(InvalidArgumentException::class, fn () => Color::Red->toArray([])));
check('toArray string no longer accepted', fn () => throws(TypeError::class, fn () => Color::Red->toArray('basic')));
check('FIELDS_* constants removed', fn () => ! defined(Color::class.'::FIELDS_BASIC'));
check('getCasesInfo', fn () => Color::getCasesInfo()['red'] === ['id' => 'red', 'title' => 'Red color'] && ! isset(Color::getCasesInfo()['yellow']) && isset(Color::getCasesInfo(onlyActive: false)['yellow']));

// Collection helpers
check('foreach', function () {
    $ids = [];
    Color::foreach(function (Color $c) use (&$ids) {
        $ids[] = $c->id();
    });

    return $ids === array_map(fn (Color $c) => $c->id(), Color::getCases());
});
check('map keyed by id', fn () => Color::map(fn (Color $c) => $c->title())['red'] === 'Red color');
check('reduce', fn () => Color::reduce(fn (?string $carry, Color $c) => ($carry ? $carry.',' : '').$c->id()) === implode(',', array_map(fn (Color $c) => $c->id(), Color::getCases())));

check('reduce initial value', fn () => Color::reduce(fn (int $n) => $n + 1, initial: 0) === 5 && Color::reduce(fn (int $n) => $n + 1, 0, false) === 6);
check('sort by field', fn () => Color::sort('hex') === [Color::Black, Color::Blue, Color::Green, Color::Red, Color::White] && Color::sort('hex', SORT_DESC)[0] === Color::White);
check('sort by callback', fn () => Color::sort(fn (Color $a, Color $b) => $a->id() <=> $b->id()) === Color::sort('value'));
check('sort invalid direction throws', fn () => throws(InvalidArgumentException::class, fn () => Color::sort('hex', 99)));
check('filter', fn () => Color::filter('test', '') === [Color::Black] && Color::filter(fn (Color $c) => $c->hex() === '#FFFF00', onlyActive: false) === [Color::Yellow]);
check('find', fn () => Color::find('hex', '#0000FF') === Color::Blue && Color::find('hex', '#FFFF00') === null && Color::find('hex', '#FFFF00', onlyActive: false) === Color::Yellow);
check('getCasesFromIds', fn () => Color::getCasesFromIds(['blue', 'nope', 'red']) === [Color::Red, Color::Blue] && Color::getCasesFromIds(['blue', 'red'], SweetOrder::Given) === [Color::Blue, Color::Red]);
check('getIdsFromCases', fn () => Color::getIdsFromCases([Color::Blue, Color::Red]) === ['red', 'blue'] && Color::getIdsFromCases([Color::Blue, Color::Red], SweetOrder::Given) === ['blue', 'red']);
check('getIdsFromCases invalid type throws', fn () => throws(InvalidArgumentException::class, fn () => Color::getIdsFromCases([Animal::Dog])));

// Case classes
check('case class name/instance', fn () => Animal::Cat->hasClass() && Animal::Cat->getClassName() === AnimalCatCaseClass::class && Animal::Cat->getClassInstance() instanceof AnimalCatCaseClass);
check('case class method via enum', fn () => Animal::Cat->meow() === 'Meow!' && Animal::Cat->doesEat(Animal::Mouse) && ! Animal::Cat->doesEat(Animal::Dog));
check('default case class', fn () => Animal::Sheep->hasClass() && Animal::Sheep->getClassName() === Animal::DEFAULT_CASE_CLASS);

// Edge cases
check('case without attribute', fn () => Size::Large->title() === 'Large' && Size::Large->isOn() && Size::Large->label() === null && count(Size::getCases()) === 3);
check('computed field reading missing property', fn () => Size::Large->shortLabel() === '' && Size::Small->shortLabel() === 'S');
check('non-public case class method ignored', fn () => Size::Small->label() === 'Small');
check('getRandomCase without cases throws', fn () => throws(InvalidArgumentException::class, fn () => Plan::getRandomCase()));
check('contract declares the trait methods', function () {
    foreach ((new ReflectionClass(SweetEnum::class))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if ($method->name !== '__call' && ! method_exists(SweetEnumContract::class, $method->name)) {
            return false;
        }
    }

    return true;
});
check('int-backed IDs', fn () => Size::Medium->id() === 2 && Size::getIdsFromCases([Size::Large]) === [3] && array_keys(Size::getCasesInfo()) === [1, 2, 3]);
check('case class instance cached', fn () => Animal::Cat->getClassInstance() === Animal::Cat->getClassInstance());
check('getCasesFromIds int-backed', fn () => Size::getCasesFromIds(['abc', 2]) === [Size::Medium]);
check('sort by enum field', fn () => Status::sort('color') === [Status::Active, Status::Inactive] && Status::sort('color', SORT_DESC) === [Status::Inactive, Status::Active]);
check('is with non-case throws', fn () => throws(InvalidArgumentException::class, fn () => Color::Red->is(['red'])));

// Without illuminate/collections (never installed here)
check('illuminate/collections not loaded', fn () => ! class_exists(Collection::class));
check('collect() throws LogicException', fn () => throws(LogicException::class, fn () => Color::collect()));
check('array access', fn () => Color::Red['hex'] === '#FF0000' && Color::Red['title'] === 'Red color' && Color::Red['unknown'] === null && isset(Color::Red['rgb']));
check('array access read-only', fn () => throws(LogicException::class, function () {
    $case = Color::Red;
    $case['hex'] = 'x';
}));
check('iterable arguments', fn () => Color::getCasesFromIds(new ArrayIterator(['blue', 'red'])) === [Color::Red, Color::Blue]
    && Color::getIdsFromCases((function () {
        yield Color::Blue;
    })()) === ['blue']
    && Color::Red->is(new ArrayIterator([Color::Red])));

if ($failures) {
    fwrite(STDERR, sprintf("FAILED %d/%d checks on PHP %s:\n - %s\n", count($failures), $total, PHP_VERSION, implode("\n - ", $failures)));
    exit(1);
}

echo sprintf("OK - %d checks passed on PHP %s\n", $total, PHP_VERSION);
