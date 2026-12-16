<?php

use Leocello\SweetEnum\Examples\Animal\Animal;
use Leocello\SweetEnum\Examples\Animal\AnimalCatCaseClass;
use Leocello\SweetEnum\Examples\Animal\AnimalDogCaseClass;
use Leocello\SweetEnum\Examples\Animal\AnimalMouseCaseClass;
use Leocello\SweetEnum\Examples\Animal\AnimalRatCaseClass;
use Leocello\SweetEnum\SweetFields;

describe('Access options', function () {
    it('can get the case related class name', function () {
        expect(Animal::Dog->getClassName())->toBe(AnimalDogCaseClass::class)
            ->and(Animal::Cat->getClassName())->toBe(AnimalCatCaseClass::class)
            ->and(Animal::Mouse->getClassName())->toBe(AnimalMouseCaseClass::class)
            ->and(Animal::Rat->getClassName())->toBe(AnimalRatCaseClass::class);
    });

    it('can get the case related class instance', function () {
        expect(Animal::Dog->getClassInstance())->toBeInstanceOf(AnimalDogCaseClass::class)
            ->and(Animal::Cat->getClassInstance())->toBeInstanceOf(AnimalCatCaseClass::class)
            ->and(Animal::Mouse->getClassInstance())->toBeInstanceOf(AnimalMouseCaseClass::class)
            ->and(Animal::Rat->getClassInstance())->toBeInstanceOf(AnimalRatCaseClass::class);
    });

    it('can access case classes functionality directly from enum case', function () {
        expect(Animal::Dog->doesEat(Animal::Cat))->toBeTrue()
            ->and(Animal::Cat->doesEat(Animal::Mouse))->toBeTrue()
            ->and(Animal::Mouse->doesEat(Animal::Dog))->toBeFalse()
            ->and(Animal::Dog->bark())->toBe('Woof!')
            ->and(Animal::Dog->meow())->toBe('Sorry, a dog cannot meow')
            ->and(Animal::Dog->squeak())->toBe('Sorry, a dog cannot squeak')
            ->and(Animal::Cat->meow())->toBe('Meow!');
    });

    it('can access base case class functionality if no specific class is assigned to case', function () {
        expect(Animal::Sheep->hasClass())->toBeTrue()
            ->and(Animal::Sheep->bark())->toBe('Sorry, a sheep cannot bark');
    });

    it('can access case class public values when returning case as array', function () {
        expect(Animal::Sheep->toArray(SweetFields::Sweet))->toMatchArray([
            'title' => 'Sheep',
            'bark' => 'Sorry, a sheep cannot bark',
            'meow' => 'Sorry, a sheep cannot meow',
            'squeak' => 'Sorry, a sheep cannot squeak',
        ]);
    });

    it('returns one case class instance per case', function () {
        expect(Animal::Cat->getClassInstance())->toBe(Animal::Cat->getClassInstance())
            ->and(Animal::Cat->getClassInstance())->not()->toBe(Animal::Dog->getClassInstance())
            ->and(Animal::Sheep->getClassInstance())->not()->toBe(Animal::Mouse->getClassInstance());
    });
});
