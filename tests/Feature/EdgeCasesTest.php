<?php

use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Plan\Plan;
use Leocello\SweetEnum\Examples\Size\Size;
use Leocello\SweetEnum\Examples\Status\Status;
use Leocello\SweetEnum\SweetEnum;
use Leocello\SweetEnum\SweetEnumContract;
use Leocello\SweetEnum\SweetFields;

describe('Cases without the SweetCase attribute', function () {
    it('uses the default attribute values', function () {
        expect(Size::Large->title())->toBe('Large')
            ->and(Size::Large->isOn())->toBeTrue()
            ->and(Size::getCases())->toBe([Size::Small, Size::Medium, Size::Large]);
    });

    it('has no custom properties', function () {
        expect(Size::Large->label())->toBeNull()
            ->and(Size::Large->label('none'))->toBe('none')
            ->and(fn () => Size::Large->label(strict: true))->toThrow(InvalidArgumentException::class);
    });

    it('can be converted to array', function () {
        $sweet = ['id' => 3, 'title' => 'Large', 'shortLabel' => ''];

        expect(Size::Large->toArray(SweetFields::Sweet))->toBe($sweet)
            ->and(Size::Large->toArray(SweetFields::Full))->toBe([
                'isOn' => true,
                'value' => 3,
                'id' => 3,
                'name' => 'Large',
                'title' => 'Large',
                'shortLabel' => '',
            ]);
    });
});

describe('Computed fields', function () {
    it('can read a property missing on the case without recursing endlessly', function () {
        expect(Size::Small->shortLabel())->toBe('S')
            ->and(Size::Large->shortLabel())->toBe('')
            ->and(Size::Large->unknown())->toBeNull()
            ->and(Size::Large->toArray(['shortLabel']))->toBe(['shortLabel' => '']);
    });
});

describe('Case classes', function () {
    it('does not call non-public case class methods as properties', function () {
        expect(Size::Small->label())->toBe('Small')
            ->and(Size::Medium->isBiggerThan(Size::Small))->toBeTrue();
    });
});

describe('getRandomCase()', function () {
    it('throws when there are no cases to pick from', function () {
        expect(fn () => Plan::getRandomCase())->toThrow(InvalidArgumentException::class)
            ->and(Plan::getRandomCase(false))->toBeInstanceOf(Plan::class);
    });
});

describe('Int-backed enums', function () {
    it('gets cases from IDs, ignoring IDs of the wrong type', function () {
        expect(Size::getCasesFromIds(['abc', 2, '1']))->toBe([Size::Small, Size::Medium])
            ->and(Size::getIdsFromCases([Size::Large, Size::Small]))->toBe([1, 3]);
    });
});

describe('Int-backed enums support', function () {
    it('uses the integer value as ID', function () {
        expect(Size::Medium->id())->toBe(2)
            ->and(Size::Medium->toArray())->toBe(['id' => 2, 'title' => 'Medium size'])
            ->and(Size::Medium['id'])->toBe(2);
    });

    it('keys collection results by the integer ID', function () {
        expect(Size::map(fn (Size $size) => $size->title()))->toBe([1 => 'Small', 2 => 'Medium size', 3 => 'Large'])
            ->and(array_keys(Size::getCasesInfo()))->toBe([1, 2, 3]);
    });

    it('filters, finds and sorts by ID', function () {
        expect(Size::filter('id', 2))->toBe([Size::Medium])
            ->and(Size::find('value', 3))->toBe(Size::Large)
            ->and(Size::sort('id', SORT_DESC))->toBe([Size::Large, Size::Medium, Size::Small]);
    });

    it('accepts numeric string IDs (e.g. from a request)', function () {
        expect(Size::getCasesFromIds(['3', '1']))->toBe([Size::Small, Size::Large]);
    });

    it('compares cases', function () {
        expect(Size::Small->is(Size::Small))->toBeTrue()
            ->and(Size::Small->is([Size::Medium, Size::Large]))->toBeFalse();
    });
});

describe('SweetEnumContract', function () {
    it('can only be implemented by backed enums', function () {
        expect(is_subclass_of(SweetEnumContract::class, BackedEnum::class))->toBeTrue();
    });

    it('declares every public method of the trait', function () {
        $traitMethods = array_map(fn (ReflectionMethod $method) => $method->name, array_filter(
            (new ReflectionClass(SweetEnum::class))->getMethods(ReflectionMethod::IS_PUBLIC),
            fn (ReflectionMethod $method) => $method->name !== '__call',
        ));

        foreach ($traitMethods as $method) {
            expect(method_exists(SweetEnumContract::class, $method))->toBeTrue("SweetEnumContract doesn't declare {$method}()");
        }
    });
});

describe('sort()', function () {
    it('sorts by a field holding enum cases using their backed value', function () {
        expect(Status::sort('color'))->toBe([Status::Active, Status::Inactive])
            ->and(Status::sort('color', SORT_DESC))->toBe([Status::Inactive, Status::Active]);
    });
});

describe('is()', function () {
    it('throws when the list contains something other than enum cases', function () {
        expect(fn () => Color::Red->is(['red']))->toThrow(InvalidArgumentException::class);
    });
});
