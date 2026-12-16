<?php

use Leocello\SweetEnum\Examples\Animal\Animal;
use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Status\Status;
use Leocello\SweetEnum\SweetOrder;

describe('reduce()', function () {
    it('starts from null when no initial value is given', function () {
        $first = 'not called';

        Color::reduce(function (mixed $carry) use (&$first) {
            if ($first === 'not called') {
                $first = $carry;
            }

            return $carry;
        });

        expect($first)->toBeNull();
    });

    it('starts from the initial value given', function () {
        $count = fn (int $carry, Color $color): int => $carry + 1;

        expect(Color::reduce($count, initial: 0))->toBe(5)
            ->and(Color::reduce($count, onlyActive: false, initial: 10))->toBe(16);
    });

    it('takes the initial value as the second positional argument', function () {
        $ids = fn (array $carry, Color $color): array => [...$carry, $color->id()];

        expect(Color::reduce($ids, [], false))->toContain('yellow')
            ->and(Color::reduce($ids, []))->not()->toContain('yellow');
    });
});

describe('sort()', function () {
    it('sorts active cases by a field name (ascending by default)', function () {
        expect(Color::sort('hex'))->toBe([Color::Black, Color::Blue, Color::Green, Color::Red, Color::White])
            ->and(Color::sort('title'))->toBe([Color::Black, Color::Blue, Color::Green, Color::Red, Color::White]);
    });

    it('sorts by a field name in descending order', function () {
        expect(Color::sort('hex', SORT_DESC))->toBe([Color::White, Color::Red, Color::Green, Color::Blue, Color::Black]);
    });

    it('sorts by the backed value when field is "value"', function () {
        expect(Color::sort('value'))->toBe([Color::Black, Color::Blue, Color::Green, Color::Red, Color::White]);
    });

    it('sorts by a computed field', function () {
        $byRgbSum = Color::sort('rgb');

        expect($byRgbSum[0])->toBe(Color::Black)
            ->and(end($byRgbSum))->toBe(Color::White);
    });

    it('includes inactive cases when asked', function () {
        expect(Color::sort('hex', onlyActive: false))
            ->toBe([Color::Black, Color::Blue, Color::Green, Color::Red, Color::Yellow, Color::White]);
    });

    it('sorts using a comparison callback, like usort()', function () {
        $byTitleLength = fn (Animal $a, Animal $b): int => strlen($a->title()) <=> strlen($b->title());

        expect(Animal::sort($byTitleLength))->toBe([Animal::Dog, Animal::Cat, Animal::Mouse, Animal::Sheep])
            ->and(Animal::sort($byTitleLength, SORT_DESC))->toBe([Animal::Mouse, Animal::Sheep, Animal::Dog, Animal::Cat]);
    });

    it('throws on an invalid direction or empty field name', function () {
        expect(fn () => Color::sort('hex', 99))->toThrow(InvalidArgumentException::class)
            ->and(fn () => Color::sort(''))->toThrow(InvalidArgumentException::class);
    });
});

describe('filter()', function () {
    it('filters active cases using a callback', function () {
        $hasColorInTitle = fn (Color $color): bool => str_contains($color->title(), 'color');

        expect(Color::filter($hasColorInTitle))->toBe([Color::Red, Color::Green, Color::Blue])
            ->and(Color::filter($hasColorInTitle, onlyActive: false))->toBe([Color::Red, Color::Green, Color::Blue, Color::Yellow]);
    });

    it('filters by field name and value', function () {
        expect(Animal::filter('squeak', 'Squeak!'))->toBe([Animal::Mouse])
            ->and(Animal::filter('squeak', 'Squeak!', onlyActive: false))->toBe([Animal::Mouse, Animal::Rat])
            ->and(Status::filter('color', Color::Green))->toBe([Status::Active])
            ->and(Color::filter('value', 'red'))->toBe([Color::Red]);
    });

    it('compares field values strictly', function () {
        expect(Color::filter('test', ''))->toBe([Color::Black])
            ->and(Color::filter('test', null))->toBe([Color::White, Color::Red, Color::Green, Color::Blue]);
    });

    it('returns an empty array when nothing matches', function () {
        expect(Color::filter('hex', '#123456'))->toBe([])
            ->and(Color::filter(fn () => false))->toBe([]);
    });

    it('throws on an empty field name', function () {
        expect(fn () => Color::filter('', 'x'))->toThrow(InvalidArgumentException::class);
    });
});

describe('find()', function () {
    it('finds the first active case using a callback', function () {
        expect(Color::find(fn (Color $color): bool => str_ends_with($color->title(), 'color')))->toBe(Color::Red);
    });

    it('finds a case by field name and value', function () {
        expect(Color::find('hex', '#0000FF'))->toBe(Color::Blue)
            ->and(Animal::find('meow', 'Meow!'))->toBe(Animal::Cat);
    });

    it('only finds inactive cases when asked', function () {
        expect(Color::find('hex', '#FFFF00'))->toBeNull()
            ->and(Color::find('hex', '#FFFF00', onlyActive: false))->toBe(Color::Yellow);
    });

    it('returns null when nothing matches', function () {
        expect(Color::find('hex', '#123456'))->toBeNull()
            ->and(Color::find(fn () => false))->toBeNull();
    });

    it('throws on an empty field name', function () {
        expect(fn () => Color::find('', 'x'))->toThrow(InvalidArgumentException::class);
    });
});

describe('getCasesFromIds()', function () {
    it('returns the cases in enum order by default, ignoring unknown and duplicate IDs', function () {
        expect(Color::getCasesFromIds(['blue', 'nope', 'red', 'blue']))->toBe([Color::Red, Color::Blue]);
    });

    it('returns the cases in the order of the IDs given', function () {
        expect(Color::getCasesFromIds(['blue', 'white', 'red'], SweetOrder::Given))->toBe([Color::Blue, Color::White, Color::Red])
            ->and(Color::getCasesFromIds(['blue', 'white', 'red'], SweetOrder::Given, SORT_DESC))->toBe([Color::Red, Color::White, Color::Blue])
            ->and(Color::getCasesFromIds(['blue', 'white', 'red'], SweetOrder::Enum, SORT_DESC))->toBe([Color::Blue, Color::Red, Color::White]);
    });

    it('sorts by a field name or callback', function () {
        $ids = ['white', 'red', 'blue'];

        expect(Color::getCasesFromIds($ids, 'hex'))->toBe([Color::Blue, Color::Red, Color::White])
            ->and(Color::getCasesFromIds($ids, 'hex', SORT_DESC))->toBe([Color::White, Color::Red, Color::Blue])
            ->and(Color::getCasesFromIds($ids, fn (Color $a, Color $b): int => $a->id() <=> $b->id()))->toBe([Color::Blue, Color::Red, Color::White]);
    });

    it('includes inactive cases', function () {
        expect(Color::getCasesFromIds(['yellow']))->toBe([Color::Yellow]);
    });

    it('returns an empty array when no IDs match', function () {
        expect(Color::getCasesFromIds([]))->toBe([])
            ->and(Color::getCasesFromIds(['nope']))->toBe([]);
    });

    it('throws on invalid IDs or direction', function () {
        expect(fn () => Color::getCasesFromIds([['red']]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => Color::getCasesFromIds(['red'], SweetOrder::Given, 99))->toThrow(InvalidArgumentException::class);
    });
});

describe('getIdsFromCases()', function () {
    it('returns the IDs in enum order by default, ignoring duplicates', function () {
        expect(Color::getIdsFromCases([Color::Blue, Color::Red, Color::Blue]))->toBe(['red', 'blue']);
    });

    it('returns the IDs in the order of the cases given', function () {
        expect(Color::getIdsFromCases([Color::Blue, Color::Yellow, Color::Red], SweetOrder::Given))->toBe(['blue', 'yellow', 'red'])
            ->and(Color::getIdsFromCases([Color::Blue, Color::Yellow, Color::Red], SweetOrder::Given, SORT_DESC))->toBe(['red', 'yellow', 'blue']);
    });

    it('sorts by a field name or callback', function () {
        $cases = [Color::White, Color::Red, Color::Blue];

        expect(Color::getIdsFromCases($cases, 'title'))->toBe(['blue', 'red', 'white'])
            ->and(Color::getIdsFromCases($cases, 'title', SORT_DESC))->toBe(['white', 'red', 'blue'])
            ->and(Color::getIdsFromCases($cases, fn (Color $a, Color $b): int => $a->hex() <=> $b->hex()))->toBe(['blue', 'red', 'white']);
    });

    it('throws when given cases of another enum or non-cases', function () {
        expect(fn () => Color::getIdsFromCases([Color::Red, Animal::Dog]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => Color::getIdsFromCases(['red']))->toThrow(InvalidArgumentException::class);
    });
});
