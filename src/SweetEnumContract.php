<?php

namespace Leocello\SweetEnum;

/**
 * Implemented by enums using the `SweetEnum` trait, which provides all the methods below. Only backed enums (string or
 * int) can implement it.
 *
 * Cases are read-only `ArrayAccess`: `$case['title']` reads any property (also used by Laravel's `data_get()`)
 *
 * @extends \ArrayAccess<string, mixed>
 */
interface SweetEnumContract extends \ArrayAccess, \BackedEnum
{
    /**
     * @var static|null
     */
    public const DEFAULT = null;

    public const DEFAULT_CASE_CLASS = null;

    // --- Case

    /**
     * @param  class-string<SweetEnumContract>  $type
     */
    public function isA(string $type): bool;

    /**
     * @param  SweetEnumContract|iterable<SweetEnumContract>  $case
     */
    public function is(SweetEnumContract|iterable $case): bool;

    public function id(): string|int;

    public function name(): string;

    public function title(): string;

    public function isOn(): bool;

    public function hasClass(): bool;

    /**
     * @return class-string<SweetCaseClass>|null
     */
    public function getClassName(): ?string;

    public function getClassInstance(): ?SweetCaseClass;

    /**
     * @param  SweetFields|array<int, string>  $fields
     * @return array<string, mixed>
     */
    public function toArray(SweetFields|array $fields = SweetFields::Basic): array;

    // --- Enum

    /**
     * @param  class-string<\UnitEnum>  $enumClass
     */
    public static function isSameAs(string $enumClass): bool;

    /**
     * @return array<int, static>
     */
    public static function getCases(bool $onlyActive = true): array;

    /**
     * @param  SweetFields|array<int, string>  $fields
     * @return array<array-key, array<string, mixed>>
     */
    public static function getCasesInfo(SweetFields|array $fields = SweetFields::Basic, bool $onlyActive = true): array;

    public static function getDefaultCase(): static;

    public static function getRandomCase(bool $onlyActive = true): static;

    /**
     * @param  \Closure(static $case):void  $callback
     */
    public static function foreach(\Closure $callback, bool $onlyActive = true): void;

    /**
     * @param  \Closure(static $case):mixed  $callback
     * @return array<array-key, mixed>
     */
    public static function map(\Closure $callback, bool $onlyActive = true): array;

    /**
     * @template T
     *
     * @param  \Closure(T $reduced, static $case):T  $callback
     * @param  T  $initial
     * @return T
     */
    public static function reduce(\Closure $callback, mixed $initial = null, bool $onlyActive = true): mixed;

    /**
     * @param  (\Closure(static $case):bool)|string  $by
     * @return array<int, static>
     */
    public static function filter(\Closure|string $by, mixed $value = null, bool $onlyActive = true): array;

    /**
     * @param  (\Closure(static $case):bool)|string  $by
     */
    public static function find(\Closure|string $by, mixed $value = null, bool $onlyActive = true): ?static;

    /**
     * @param  (\Closure(static $a, static $b):int)|string  $by
     * @return array<int, static>
     */
    public static function sort(\Closure|string $by, int $direction = SORT_ASC, bool $onlyActive = true): array;

    /**
     * @param  iterable<string|int>  $ids
     * @param  SweetOrder|(\Closure(static $a, static $b):int)|string  $orderBy
     * @return array<int, static>
     */
    public static function getCasesFromIds(iterable $ids, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): array;

    /**
     * @param  iterable<static>  $cases
     * @param  SweetOrder|(\Closure(static $a, static $b):int)|string  $orderBy
     * @return array<int, string|int>
     */
    public static function getIdsFromCases(iterable $cases, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): array;

    /**
     * Requires the optional package `illuminate/collections`
     *
     * @return SweetEnumCollection<int, static>
     */
    public static function collect(bool $onlyActive = true): SweetEnumCollection;
}
