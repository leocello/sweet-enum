<?php

use Illuminate\Support\Collection;
use Leocello\SweetEnum\Examples\Animal\Animal;
use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Size\Size;
use Leocello\SweetEnum\Examples\Status\Status;
use Leocello\SweetEnum\SweetEnumCollection;
use Leocello\SweetEnum\SweetFields;
use Leocello\SweetEnum\SweetOrder;

describe('collect()', function () {
    it('returns the active cases as a SweetEnumCollection', function () {
        expect(Color::collect())->toBeInstanceOf(SweetEnumCollection::class)
            ->and(Color::collect()->all())->toBe(Color::getCases())
            ->and(Color::collect(false)->all())->toBe(Color::cases());
    });
});

describe('SweetEnumCollection::fromIds()', function () {
    it('creates a collection from IDs, like getCasesFromIds()', function () {
        expect(SweetEnumCollection::fromIds(Color::class, ['blue', 'nope', 'red'])->all())->toBe([Color::Red, Color::Blue])
            ->and(SweetEnumCollection::fromIds(Color::class, collect(['blue', 'red']), SweetOrder::Given)->all())->toBe([Color::Blue, Color::Red])
            ->and(SweetEnumCollection::fromIds(Color::class, ['white', 'red'], 'hex', SORT_DESC)->all())->toBe([Color::White, Color::Red]);
    });

    it('throws when the class is not a SweetEnum', function () {
        expect(fn () => SweetEnumCollection::fromIds(SweetFields::class, ['basic']))->toThrow(InvalidArgumentException::class)
            ->and(fn () => SweetEnumCollection::fromIds('NotAClass', ['x']))->toThrow(InvalidArgumentException::class);
    });
});

describe('Laravel field based methods', function () {
    it('read SweetEnum properties', function () {
        expect(Color::collect()->where('hex', '#FF0000')->values()->all())->toBe([Color::Red])
            ->and(Color::collect()->firstWhere('hex', '#0000FF'))->toBe(Color::Blue)
            ->and(Color::collect()->sortBy('hex')->values()->all())->toBe(Color::sort('hex'))
            ->and(Color::collect()->sortByDesc('title')->values()->all())->toBe(Color::sort('title', SORT_DESC))
            ->and(Color::collect()->pluck('hex', 'id')->all())->toBe(['white' => '#FFFFFF', 'black' => '#000000', 'red' => '#FF0000', 'green' => '#00FF00', 'blue' => '#0000FF'])
            ->and(Color::collect()->keyBy('id')->keys()->all())->toBe(['white', 'black', 'red', 'green', 'blue'])
            ->and(Animal::collect(false)->groupBy('squeak')->map->count()->all())->toBe(['Sorry, a dog cannot squeak' => 1, 'Sorry, a cat cannot squeak' => 1, 'Squeak!' => 2, 'Sorry, a sheep cannot squeak' => 1])
            ->and(Status::collect()->where('color', Color::Red)->values()->all())->toBe([Status::Inactive]);
    });

    it('keep collection methods matching the array methods', function () {
        expect(Color::collect()->filter(fn (Color $color) => $color->isA(Color::class))->values()->all())->toBe(Color::getCases())
            ->and(Color::collect()->first(fn (Color $color) => $color->hex() === '#FF0000'))->toBe(Color::find('hex', '#FF0000'))
            ->and(Color::collect()->reduce(fn (int $count) => $count + 1, 0))->toBe(Color::reduce(fn (int $count) => $count + 1, 0))
            ->and(Color::collect()->keyBy('id')->map->title()->all())->toBe(Color::map(fn (Color $color) => $color->title()));
    });
});

describe('SweetEnumCollection methods', function () {
    it('returns the IDs', function () {
        expect(Color::collect()->ids())->toBeInstanceOf(Collection::class)
            ->and(Color::collect()->ids())->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and(Color::collect()->ids()->all())->toBe(['white', 'black', 'red', 'green', 'blue'])
            ->and(Size::collect()->ids()->all())->toBe([1, 2, 3]);
    });

    it('returns the info keyed by ID, like getCasesInfo()', function () {
        expect(Color::collect()->toInfo()->all())->toBe(Color::getCasesInfo())
            ->and(Color::collect(false)->toInfo(SweetFields::Full)->all())->toBe(Color::getCasesInfo(SweetFields::Full, false))
            ->and(Color::collect()->toInfo(['hex'])->all())->toBe(Color::getCasesInfo(['hex']));
    });

    it('keeps only active cases', function () {
        expect(Color::collect(false)->onlyActive()->all())->toBe(Color::getCases())
            ->and(Color::collect(false)->onlyActive())->toBeInstanceOf(SweetEnumCollection::class);
    });

    it('orders the cases', function () {
        $colors = new SweetEnumCollection([Color::Blue, Color::White, Color::Red]);

        expect($colors->ordered()->all())->toBe([Color::White, Color::Red, Color::Blue])
            ->and($colors->ordered(SweetOrder::Enum, SORT_DESC)->all())->toBe([Color::Blue, Color::Red, Color::White])
            ->and($colors->ordered(SweetOrder::Given)->all())->toBe([Color::Blue, Color::White, Color::Red])
            ->and($colors->ordered(SweetOrder::Given, SORT_DESC)->all())->toBe([Color::Red, Color::White, Color::Blue])
            ->and($colors->ordered('hex')->all())->toBe([Color::Blue, Color::Red, Color::White])
            ->and($colors->ordered('hex', SORT_DESC)->all())->toBe([Color::White, Color::Red, Color::Blue])
            ->and($colors->ordered(fn (Color $a, Color $b) => $a->id() <=> $b->id())->all())->toBe([Color::Blue, Color::Red, Color::White])
            ->and(Status::collect()->ordered('color', SORT_DESC)->all())->toBe([Status::Inactive, Status::Active])
            ->and((new SweetEnumCollection)->ordered()->all())->toBe([]);
    });

    it('throws on invalid order arguments', function () {
        expect(fn () => Color::collect()->ordered('hex', 99))->toThrow(InvalidArgumentException::class)
            ->and(fn () => Color::collect()->ordered(''))->toThrow(InvalidArgumentException::class);
    });

    it('checks if it contains a case, given as case or ID', function () {
        $colors = new SweetEnumCollection([Color::Blue, Color::Red]);

        expect($colors->containsCase(Color::Red))->toBeTrue()
            ->and($colors->containsCase('blue'))->toBeTrue()
            ->and($colors->containsCase(Color::White))->toBeFalse()
            ->and($colors->containsCase('nope'))->toBeFalse()
            ->and(Size::collect()->containsCase(2))->toBeTrue()
            ->and(Size::collect()->containsCase('2'))->toBeTrue()
            ->and(Size::collect()->containsCase('abc'))->toBeFalse()
            ->and((new SweetEnumCollection)->containsCase('red'))->toBeFalse()
            ->and(fn () => $colors->containsCase(Animal::Dog))->toThrow(InvalidArgumentException::class);
    });

    it('throws when the items are not cases of the same SweetEnum', function () {
        expect(fn () => (new SweetEnumCollection(['red']))->ids())->toThrow(InvalidArgumentException::class)
            ->and(fn () => (new SweetEnumCollection([Color::Red, Animal::Dog]))->toInfo())->toThrow(InvalidArgumentException::class);
    });
});

describe('Results that are no longer cases', function () {
    it('are base collections', function () {
        $colors = Color::collect();

        expect($colors->map(fn (Color $color) => $color->title()))->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->map(fn (Color $color) => $color))->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->mapWithKeys(fn (Color $color) => [$color->id() => $color->hex()]))->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->mapWithKeys(fn (Color $color) => [$color->id() => $color]))->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->pluck('hex'))->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->keys())->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->countBy('isOn'))->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->countBy('isOn')->all())->toBe([1 => 5])
            ->and($colors->partition('hex', '#FF0000'))->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->partition('hex', '#FF0000')->first()->values()->all())->toBe([Color::Red])
            ->and($colors->zip([1, 2]))->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and($colors->pad(7, null))->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and((new SweetEnumCollection(['a', 'b']))->flip())->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and((new SweetEnumCollection([[Color::Red], [Color::Blue]]))->collapse())->not()->toBeInstanceOf(SweetEnumCollection::class)
            ->and((new SweetEnumCollection([[Color::Red], [Color::Blue]]))->flatten())->not()->toBeInstanceOf(SweetEnumCollection::class);
    });
});
