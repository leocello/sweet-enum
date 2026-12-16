<?php

use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Plan\Plan;
use Leocello\SweetEnum\Examples\Size\Size;
use Leocello\SweetEnum\Examples\Status\Status;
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
        $sweet = ['id' => '3', 'title' => 'Large', 'shortLabel' => ''];

        expect(Size::Large->toArray(SweetFields::Sweet))->toBe($sweet)
            ->and(Size::Large->toArray(Size::FIELDS_SWEET))->toBe($sweet)
            ->and(Size::Large->toArray(SweetFields::Full))->toBe([
                'isOn' => true,
                'value' => 3,
                'id' => '3',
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
            ->and(Size::getIdsFromCases([Size::Large, Size::Small]))->toBe(['1', '3']);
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
