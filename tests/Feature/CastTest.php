<?php

use Leocello\SweetEnum\Casts\AsSweetEnumCollection;
use Leocello\SweetEnum\Examples\Animal\Animal;
use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Size\Size;
use Leocello\SweetEnum\SweetEnumCollection;
use Leocello\SweetEnum\SweetFields;
use Leocello\SweetEnum\Tests\Fixtures\Palette;

describe('AsSweetEnumCollection cast', function () {
    it('builds the cast definition', function () {
        expect(AsSweetEnumCollection::of(Color::class))->toBe(AsSweetEnumCollection::class.':'.Color::class);
    });

    it('stores the IDs as JSON, keeping order and removing duplicates', function () {
        $palette = new Palette(['colors' => [Color::Blue, 'red', Color::Blue]]);

        expect($palette->getAttributes()['colors'])->toBe('["blue","red"]');
    });

    it('accepts a SweetEnumCollection, a collection or null', function () {
        expect((new Palette(['colors' => Color::collect()->where('hex', '#FF0000')]))->getAttributes()['colors'])->toBe('["red"]')
            ->and((new Palette(['colors' => collect(['green'])]))->getAttributes()['colors'])->toBe('["green"]')
            ->and((new Palette(['colors' => null]))->getAttributes()['colors'])->toBeNull();
    });

    it('stores int-backed values as integers', function () {
        expect((new Palette(['sizes' => [Size::Large, 1, '2']]))->getAttributes()['sizes'])->toBe('[3,1,2]');
    });

    it('reads a SweetEnumCollection in the stored order', function () {
        $palette = (new Palette)->setRawAttributes(['colors' => '["blue","yellow","red"]']);

        expect($palette->colors)->toBeInstanceOf(SweetEnumCollection::class)
            ->and($palette->colors->all())->toBe([Color::Blue, Color::Yellow, Color::Red])
            ->and($palette->colors->toInfo(SweetFields::Original)->keys()->all())->toBe(['blue', 'yellow', 'red']);
    });

    it('ignores IDs that are no longer cases when reading', function () {
        $palette = (new Palette)->setRawAttributes(['colors' => '["blue","purple"]']);

        expect($palette->colors->all())->toBe([Color::Blue]);
    });

    it('reads null for missing or invalid JSON', function () {
        expect((new Palette)->colors)->toBeNull()
            ->and((new Palette)->setRawAttributes(['colors' => 'not json'])->colors)->toBeNull();
    });

    it('stores changes made to the collection', function () {
        $palette = (new Palette)->setRawAttributes(['colors' => '["blue"]']);

        $palette->colors->push(Color::Green);

        expect($palette->getDirty())->toBe(['colors' => '["blue","green"]']);
    });

    it('serializes the IDs', function () {
        expect((new Palette(['colors' => [Color::Red, Color::Blue]]))->toArray())->toBe(['colors' => ['red', 'blue']]);
    });

    it('throws on invalid values', function () {
        expect(fn () => new Palette(['colors' => ['purple']]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => new Palette(['colors' => [Animal::Dog]]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => new Palette(['colors' => Color::Red]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => new Palette(['sizes' => ['abc']]))->toThrow(InvalidArgumentException::class);
    });

    it('throws when the cast is not given a SweetEnum class', function () {
        expect(fn () => AsSweetEnumCollection::castUsing([]))->toThrow(InvalidArgumentException::class)
            ->and(fn () => AsSweetEnumCollection::castUsing([SweetFields::class]))->toThrow(InvalidArgumentException::class);
    });
});
