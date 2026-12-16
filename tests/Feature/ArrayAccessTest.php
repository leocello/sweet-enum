<?php

use Leocello\SweetEnum\Examples\Animal\Animal;
use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Size\Size;

describe('Array access', function () {
    it('reads basic, custom and computed properties', function () {
        expect(Color::Red['value'])->toBe('red')
            ->and(Color::Red['name'])->toBe('Red')
            ->and(Color::Red['id'])->toBe('red')
            ->and(Color::Red['title'])->toBe('Red color')
            ->and(Color::Red['isOn'])->toBeTrue()
            ->and(Color::Red['hex'])->toBe('#FF0000')
            ->and(Color::Red['rgb'])->toBe([255, 0, 0]);
    });

    it('reads public methods of the enum and of case classes', function () {
        expect(Color::Red['cmyk'])->toBe(Color::Red->cmyk())
            ->and(Animal::Dog['bark'])->toBe('Woof!')
            ->and(Animal::Cat['bark'])->toBe('Sorry, a cat cannot bark');
    });

    it('returns null for missing properties and methods that need arguments or are not public', function () {
        expect(Color::Red['unknown'])->toBeNull()
            ->and(Color::Red['isA'])->toBeNull()
            ->and(Animal::Cat['doesEat'])->toBeNull()
            ->and(Size::Large['label'])->toBeNull()
            ->and(Color::Red[0])->toBeNull();
    });

    it('supports isset()', function () {
        expect(isset(Color::Red['hex']))->toBeTrue()
            ->and(isset(Color::Red['title']))->toBeTrue()
            ->and(isset(Color::Red['unknown']))->toBeFalse()
            ->and(isset(Color::Red['getCases']))->toBeFalse();
    });

    it('is read-only', function () {
        $case = Color::Red;

        expect(function () use ($case) {
            $case['hex'] = '#000000';
        })->toThrow(LogicException::class)
            ->and(function () use ($case) {
                unset($case['hex']);
            })->toThrow(LogicException::class);
    });

    it('works with data_get()', function () {
        $data = ['palette' => ['main' => Color::Blue]];

        expect(data_get($data, 'palette.main.hex'))->toBe('#0000FF')
            ->and(data_get($data, 'palette.main.unknown', 'default'))->toBe('default');
    });
});

describe('Iterable arguments', function () {
    it('accepts collections and other iterables', function () {
        $generator = (function () {
            yield Color::Blue;
            yield Color::Red;
        })();

        expect(Color::getCasesFromIds(collect(['blue', 'red'])))->toBe([Color::Red, Color::Blue])
            ->and(Color::getIdsFromCases(new ArrayIterator([Color::Blue, Color::Red])))->toBe(['red', 'blue'])
            ->and(Color::Red->is($generator))->toBeTrue()
            ->and(Color::Red->is(collect([Color::Blue])))->toBeFalse();
    });
});
