<?php

namespace Leocello\SweetEnum;

/**
 * Implemented by enums using the `SweetEnum` trait (which provides the methods below). Only backed enums (string or
 * int) can implement it.
 *
 * Cases are read-only `ArrayAccess`: `$case['title']` reads any property (also used by Laravel's `data_get()`)
 *
 * @extends \ArrayAccess<string, mixed>
 *
 * (`$direction = 4` below is `SORT_ASC`: PHPDoc defaults can't reference constants)
 *
 * @method static bool isSameAs(string $enumClass)
 * @method static array<int, static> getCases(bool $onlyActive = true)
 * @method static array<array-key, array<string, mixed>> getCasesInfo(SweetFields|array<int, string> $fields = SweetFields::Basic, bool $onlyActive = true)
 * @method static static getDefaultCase()
 * @method static static getRandomCase(bool $onlyActive = true)
 * @method static void foreach(\Closure $callback, bool $onlyActive = true)
 * @method static array<array-key, mixed> map(\Closure $callback, bool $onlyActive = true)
 * @method static mixed reduce(\Closure $callback, mixed $initial = null, bool $onlyActive = true)
 * @method static array<int, static> filter(\Closure|string $by, mixed $value = null, bool $onlyActive = true)
 * @method static static|null find(\Closure|string $by, mixed $value = null, bool $onlyActive = true)
 * @method static array<int, static> sort(\Closure|string $by, int $direction = 4, bool $onlyActive = true)
 * @method static array<int, static> getCasesFromIds(iterable<string|int> $ids, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = 4)
 * @method static array<int, string|int> getIdsFromCases(iterable<static> $cases, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = 4)
 * @method static SweetEnumCollection<int, static> collect(bool $onlyActive = true)
 * @method bool isA(string $type)
 * @method bool is(SweetEnumContract|iterable<SweetEnumContract> $case)
 * @method string|int id()
 * @method string name()
 * @method string title()
 * @method bool isOn()
 * @method bool hasClass()
 * @method string|null getClassName()
 * @method SweetCaseClass|null getClassInstance()
 * @method array<string, mixed> toArray(SweetFields|array<int, string> $fields = SweetFields::Basic)
 */
interface SweetEnumContract extends \ArrayAccess, \BackedEnum
{
    /**
     * @var static|null
     */
    public const DEFAULT = null;

    public const DEFAULT_CASE_CLASS = null;
}
