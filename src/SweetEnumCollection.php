<?php

namespace Leocello\SweetEnum;

use Illuminate\Support\Collection;

/**
 * Collection of SweetEnum cases. Requires the optional package `illuminate/collections`.
 *
 * Cases are `ArrayAccess`, so Laravel's field based methods (`where()`, `firstWhere()`, `sortBy()`, `pluck()`,
 * `keyBy()`, `groupBy()`...) read any SweetEnum property: `Color::collect()->where('hex', '#FF0000')`.
 *
 * Methods whose result can't be cases anymore (`pluck()`, `keys()`, `map()` to other values...) return a base
 * `Collection`, like Eloquent collections do.
 *
 * @template TKey of array-key
 * @template TCase of SweetEnumContract
 *
 * @extends Collection<TKey, TCase>
 *
 * @phpstan-consistent-constructor
 */
class SweetEnumCollection extends Collection
{
    /**
     * Creates a collection with the cases matching the IDs given (unknown IDs are ignored, duplicates returned once)
     *
     * @template TEnum of SweetEnumContract
     *
     * @param  class-string<TEnum>  $enumClass
     * @param  iterable<string|int>  $ids
     * @param  SweetOrder|(\Closure(TEnum $a, TEnum $b):int)|string  $orderBy
     * @param  int  $direction  `SORT_ASC` or `SORT_DESC`
     * @return static<int, TEnum>
     */
    public static function fromIds(string $enumClass, iterable $ids, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): static
    {
        if (! enum_exists($enumClass) || ! is_subclass_of($enumClass, SweetEnumContract::class)) {
            throw new \InvalidArgumentException(sprintf('"%s" is not a SweetEnum', $enumClass));
        }

        return new static($enumClass::getCasesFromIds($ids, $orderBy, $direction));
    }

    /**
     * Returns the IDs of the cases
     *
     * @return Collection<int, string|int>
     */
    public function ids(): Collection
    {
        $this->sweetEnumClass();

        return $this->toBase()->map(fn (SweetEnumContract $case): string|int => $case->id())->values();
    }

    /**
     * Returns the info of each case, keyed by ID (like `getCasesInfo()`)
     *
     * @param  SweetFields|array<int, string>  $fields
     * @return Collection<array-key, array<string, mixed>>
     */
    public function toInfo(SweetFields|array $fields = SweetFields::Basic): Collection
    {
        $this->sweetEnumClass();

        return $this->toBase()->mapWithKeys(fn (SweetEnumContract $case): array => [$case->id() => $case->toArray($fields)]);
    }

    /**
     * Returns only the active cases (`isOn: true`)
     *
     * @return static<int, TCase>
     */
    public function onlyActive(): static
    {
        $this->sweetEnumClass();

        return $this->filter(fn (SweetEnumContract $case): bool => $case->isOn())->values();
    }

    /**
     * Returns the cases ordered by enum declaration order, the current order, a comparison callback or a field name
     *
     * @param  SweetOrder|(\Closure(TCase $a, TCase $b):int)|string  $orderBy
     * @param  int  $direction  `SORT_ASC` or `SORT_DESC`
     * @return static<int, TCase>
     */
    public function ordered(SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): static
    {
        if ($direction !== SORT_ASC && $direction !== SORT_DESC) {
            throw new \InvalidArgumentException('Sort direction must be SORT_ASC or SORT_DESC');
        }

        if ($orderBy === '') {
            throw new \InvalidArgumentException('Field name cannot be empty');
        }

        $enumClass = $this->sweetEnumClass();
        $descending = $direction === SORT_DESC;

        if (is_null($enumClass)) {
            return new static;
        }

        if ($orderBy === SweetOrder::Given) {
            return $descending ? $this->reverse()->values() : $this->values();
        }

        if ($orderBy === SweetOrder::Enum) {
            $positions = array_flip(array_map(fn (\UnitEnum $case): string => $case->name, $enumClass::cases()));

            return $this->sortBy(fn (\UnitEnum $case): int => $positions[$case->name], SORT_REGULAR, $descending)->values();
        }

        if ($orderBy instanceof \Closure) {
            return $this->sort($descending ? fn ($a, $b): int => $orderBy($b, $a) : $orderBy)->values();
        }

        return $this->sortBy(fn (SweetEnumContract $case): mixed => self::sweetComparableValue($case[$orderBy]), SORT_REGULAR, $descending)
            ->values();
    }

    /**
     * Checks if the collection contains the case, given as a case or its ID
     */
    public function containsCase(SweetEnumContract|string|int $case): bool
    {
        $enumClass = $this->sweetEnumClass();

        if (is_null($enumClass)) {
            return false;
        }

        if (! $case instanceof SweetEnumContract) {
            try {
                $case = $enumClass::tryFrom($case);
            } catch (\TypeError) {
                return false; // e.g. a non-numeric string ID for an int-backed enum
            }

            if (is_null($case)) {
                return false;
            }
        }

        if (! $case instanceof $enumClass) {
            throw new \InvalidArgumentException('Invalid enum case type');
        }

        return in_array($case, $this->items, true);
    }

    // --- Results that are no longer cases: base collections (same overrides as Eloquent collections)

    /**
     * @param  callable(TCase, TKey): mixed  $callback
     * @return Collection<TKey, mixed>
     */
    public function map(callable $callback)
    {
        $result = parent::map($callback);

        return $result->contains(fn ($item): bool => ! $item instanceof SweetEnumContract) ? $result->toBase() : $result;
    }

    /**
     * @param  callable(TCase, TKey): array<array-key, mixed>  $callback
     * @return Collection<array-key, mixed>
     */
    public function mapWithKeys(callable $callback)
    {
        $result = parent::mapWithKeys($callback);

        return $result->contains(fn ($item): bool => ! $item instanceof SweetEnumContract) ? $result->toBase() : $result;
    }

    /**
     * @param  (callable(TCase, TKey): array-key)|string|null  $countBy
     * @return Collection<array-key, int>
     */
    public function countBy($countBy = null)
    {
        return $this->toBase()->countBy($countBy);
    }

    /**
     * @return Collection<int, mixed>
     */
    public function collapse()
    {
        return $this->toBase()->collapse();
    }

    /**
     * @param  int  $depth
     * @return Collection<int, mixed>
     */
    public function flatten($depth = INF) // @phpstan-ignore parameter.defaultValue (same signature as Laravel's)
    {
        return $this->toBase()->flatten($depth);
    }

    /**
     * @return Collection<array-key, TKey>
     */
    public function flip()
    {
        // @phpstan-ignore return.type (cases can't be keys: only meaningful once mapped to other values)
        return $this->toBase()->flip();
    }

    /**
     * @return Collection<int, TKey>
     */
    public function keys()
    {
        return $this->toBase()->keys();
    }

    /**
     * @param  int  $size
     * @param  mixed  $value
     * @return Collection<int, mixed>
     */
    public function pad($size, $value)
    {
        return $this->toBase()->pad($size, $value);
    }

    /**
     * @param  (callable(TCase, TKey): bool)|string  $key
     * @param  mixed  $operator
     * @param  mixed  $value
     * @return Collection<int, SweetEnumCollection<array-key, TCase>>
     */
    public function partition($key, $operator = null, $value = null)
    {
        // @phpstan-ignore return.type (Laravel's PHPDoc types the inner collections' keys as int<0, 1>)
        return parent::partition(...func_get_args())->toBase();
    }

    /**
     * @param  string|array<array-key, string>|int|null  $value
     * @param  string|null  $key
     * @return Collection<array-key, mixed>
     */
    public function pluck($value, $key = null)
    {
        return $this->toBase()->pluck($value, $key);
    }

    /**
     * @param  mixed  ...$items
     * @return Collection<int, Collection<int, mixed>>
     */
    public function zip($items)
    {
        // @phpstan-ignore argument.templateType (same as Eloquent collections: items are passed through)
        return $this->toBase()->zip(...func_get_args());
    }

    // ---

    /**
     * Returns the enum class of the cases (`null` if empty), checking they are all cases of the same SweetEnum
     *
     * @return class-string<TCase>|null
     */
    private function sweetEnumClass(): ?string
    {
        $enumClass = null;

        foreach ($this->items as $item) {
            if (! $item instanceof SweetEnumContract) {
                throw new \InvalidArgumentException('The collection must only contain SweetEnum cases');
            }

            $enumClass ??= $item::class;

            if (! $item instanceof $enumClass) {
                throw new \InvalidArgumentException('The collection must only contain cases of the same enum');
            }
        }

        return $enumClass;
    }

    /**
     * Enum cases can't be compared with `<=>`, so they are compared by their backed value (or name)
     */
    private static function sweetComparableValue(mixed $value): mixed
    {
        if ($value instanceof \BackedEnum) {
            return $value->value;
        }

        if ($value instanceof \UnitEnum) {
            return $value->name;
        }

        return $value;
    }
}
