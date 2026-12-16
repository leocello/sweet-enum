<?php

namespace Leocello\SweetEnum\Casts;

use Illuminate\Contracts\Database\Eloquent\Castable;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;
use Leocello\SweetEnum\SweetEnumCollection;
use Leocello\SweetEnum\SweetEnumContract;
use Leocello\SweetEnum\SweetOrder;

/**
 * Eloquent cast for an attribute storing a JSON array of enum IDs, read as a SweetEnumCollection.
 * Requires the optional package `illuminate/database`.
 *
 * Usage: `'colors' => AsSweetEnumCollection::of(Color::class)`
 *
 * - Stored order is kept, duplicates are removed
 * - IDs that are no longer cases of the enum are ignored when reading
 * - Accepts a SweetEnumCollection or any iterable of cases and/or IDs when writing
 */
class AsSweetEnumCollection implements Castable
{
    /**
     * @param  array{0?: class-string<SweetEnumContract>}  $arguments
     * @return CastsAttributes<SweetEnumCollection<int, SweetEnumContract>, iterable<SweetEnumContract|string|int>>
     */
    public static function castUsing(array $arguments)
    {
        $enumClass = $arguments[0] ?? '';

        if (! enum_exists($enumClass) || ! is_subclass_of($enumClass, SweetEnumContract::class)) {
            throw new \InvalidArgumentException('AsSweetEnumCollection requires a SweetEnum class, e.g. AsSweetEnumCollection::of(Color::class)');
        }

        return new class($enumClass) implements CastsAttributes
        {
            /**
             * @param  class-string<SweetEnumContract>  $enumClass
             */
            public function __construct(protected string $enumClass)
            {
                //
            }

            /**
             * @param  Model  $model
             * @param  string  $key
             * @param  mixed  $value
             * @param  array<string, mixed>  $attributes
             * @return SweetEnumCollection<int, SweetEnumContract>|null
             */
            public function get($model, $key, $value, $attributes)
            {
                if (! isset($attributes[$key])) {
                    return null;
                }

                $data = json_decode($attributes[$key], true);

                if (! is_array($data)) {
                    return null;
                }

                return SweetEnumCollection::fromIds($this->enumClass, $data, SweetOrder::Given);
            }

            /**
             * @param  Model  $model
             * @param  string  $key
             * @param  mixed  $value
             * @param  array<string, mixed>  $attributes
             * @return array<string, string|false|null>
             */
            public function set($model, $key, $value, $attributes)
            {
                return [$key => is_null($value) ? null : json_encode($this->storableValues($value))];
            }

            /**
             * @param  Model  $model
             * @param  mixed  $value
             * @param  array<string, mixed>  $attributes
             * @return array<int, string|int>|null
             */
            public function serialize($model, string $key, $value, array $attributes): ?array
            {
                return is_null($value) ? null : $this->storableValues($value);
            }

            /**
             * @return array<int, string|int>
             */
            protected function storableValues(mixed $value): array
            {
                if (! is_iterable($value)) {
                    throw new \InvalidArgumentException(sprintf('A list of %s cases or IDs is expected', $this->enumClass));
                }

                $values = [];

                foreach ($value as $item) {
                    if (is_string($item) || is_int($item)) {
                        try {
                            $item = ($this->enumClass)::tryFrom($item) ?? $item;
                        } catch (\TypeError) {
                            // e.g. a non-numeric string ID for an int-backed enum: invalid below
                        }
                    }

                    if (! $item instanceof $this->enumClass) {
                        throw new \InvalidArgumentException(sprintf('Invalid %s case: %s', $this->enumClass, get_debug_type($item)));
                    }

                    if (! in_array($item->value, $values, true)) {
                        $values[] = $item->value;
                    }
                }

                return $values;
            }
        };
    }

    /**
     * Returns the cast definition for the enum class given
     *
     * @param  class-string<SweetEnumContract>  $enumClass
     */
    public static function of(string $enumClass): string
    {
        return static::class.':'.$enumClass;
    }
}
