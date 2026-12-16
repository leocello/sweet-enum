<?php

namespace Leocello\SweetEnum;

use Illuminate\Support\Collection;

/**
 * @mixin \BackedEnum
 * @mixin SweetEnumContract
 */
trait SweetEnum
{
    /**
     * Checks if the class name given is the same as static::class
     *
     * @param  class-string<\UnitEnum>  $enumClass
     */
    public static function isSameAs(string $enumClass): bool
    {
        return $enumClass === static::class;
    }

    /**
     * Checks if enum case if of type given
     *
     * @param  class-string<SweetEnumContract>  $type
     */
    public function isA(string $type): bool
    {
        return static::isSameAs($type);
    }

    /**
     * Checks if this enum case is the case passed (or one of the cases passed in case of a list, e.g. array or collection)
     *
     * @param  SweetEnumContract|iterable<SweetEnumContract>  $case
     */
    public function is(SweetEnumContract|iterable $case): bool
    {
        if (is_iterable($case)) {
            $case = is_array($case) ? $case : iterator_to_array($case, false);

            foreach ($case as $caseItem) {
                if (! $caseItem instanceof SweetEnumContract || ! $caseItem->isA(static::class)) {
                    throw new \InvalidArgumentException('Invalid enum case type');
                }
            }

            foreach ($case as $caseItem) {
                if ($this->is($caseItem)) {
                    return true;
                }
            }

            return false;
        }

        if (! $case->isA(static::class)) {
            throw new \InvalidArgumentException('Invalid enum case type');
        }

        return $case->value == $this->value;
    }

    /**
     * Returns case ID (alias of `->value`)
     */
    public function id(): string
    {
        return $this->value;
    }

    /**
     * Returns case name (alias of `->name`)
     */
    public function name(): string
    {
        return $this->name;
    }

    /**
     * Returns case title defined in the attributes (default: case name)
     */
    public function title(): string
    {
        if (is_null($this->getEnumCaseAttribute()->title)) {
            return $this->name();
        }

        return $this->getEnumCaseAttribute()->title;
    }

    /**
     * Returns the value of `isOn` defined in the attributes (default: `true`)
     */
    public function isOn(): bool
    {
        return $this->getEnumCaseAttribute()->isOn;
    }

    // ---

    /**
     * Checks if case has a case class associated
     */
    public function hasClass(): bool
    {
        return ! is_null($this->getClassName()) || ! is_null(static::DEFAULT_CASE_CLASS);
    }

    /**
     * Returns the case class name if case has one associated, otherwise `null`
     */
    public function getClassName(): ?string
    {
        return $this->getEnumCaseAttribute()->caseClass ?? static::DEFAULT_CASE_CLASS;
    }

    /**
     * Returns an instance of the case class if case has one associated, otherwise `null`
     */
    public function getClassInstance(): ?SweetCaseClass
    {
        if (! $this->hasClass()) {
            return null;
        }

        $class = $this->getClassName();

        return new $class($this);
    }

    // ---

    /**
     * Returns the enum case info as an array with the fields or fields type passed
     *
     * @param  SweetFields|array|string  $fields
     *                                            Values accepted:
     *                                            - Any case from SweetFields
     *                                            - custom array of property names
     */
    public function toArray(SweetFields|array|string $fields = SweetFields::Basic): array
    {
        if (is_array($fields)) {
            if (count($fields) < 1) {
                throw new \InvalidArgumentException('You need to pass at least one field in array');
            }

            $computed = $this->sweetComputedFields();

            $output = [];

            foreach ($fields as $field) {
                if (isset($computed[$field])) {
                    $output[$field] = $computed[$field];

                    continue;
                }

                $output[$field] = $this->{$field}();
            }

            return $output;
        }

        if ($fields instanceof SweetFields) {
            switch ($fields) {
                case SweetFields::Original:
                    return [
                        'value' => $this->value,
                        'name' => $this->name,
                    ];
                case SweetFields::Basic:
                    return [
                        'id' => $this->id(),
                        'title' => $this->title(),
                    ];
                case SweetFields::BasicWithStatus:
                    return [
                        'isOn' => $this->isOn(),
                        'id' => $this->id(),
                        'title' => $this->title(),
                    ];
                case SweetFields::Sweet:
                    $output = [
                        'id' => $this->id(),
                        'title' => $this->title(),
                    ];

                    $this->addCustomAndComputedFieldsToArrayOutput($output);

                    return $output;

                case SweetFields::Full:
                    $output = [
                        'isOn' => $this->isOn(),
                        'value' => $this->value,
                        'id' => $this->id(),
                        'name' => $this->name,
                        'title' => $this->title(),
                    ];

                    $this->addCustomAndComputedFieldsToArrayOutput($output);

                    return $output;
            }
        }

        switch ($fields) {
            case self::FIELDS_ORIGINAL:
                return [
                    'value' => $this->value,
                    'name' => $this->name,
                ];
            case self::FIELDS_BASIC:
                return [
                    'id' => $this->id(),
                    'title' => $this->title(),
                ];
            case self::FIELDS_BASIC_WITH_STATUS:
                return [
                    'isOn' => $this->isOn(),
                    'id' => $this->id(),
                    'title' => $this->title(),
                ];
            case self::FIELDS_SWEET:
                $output = [
                    'id' => $this->id(),
                    'title' => $this->title(),
                ];

                $this->addCustomAndComputedFieldsToArrayOutput($output);

                return $output;

            case self::FIELDS_FULL:
                $output = [
                    'isOn' => $this->isOn(),
                    'value' => $this->value,
                    'id' => $this->id(),
                    'name' => $this->name,
                    'title' => $this->title(),
                ];

                $this->addCustomAndComputedFieldsToArrayOutput($output);

                return $output;
        }

        throw new \InvalidArgumentException('Fields argument is invalid');
    }

    private function addCustomAndComputedFieldsToArrayOutput(array &$output): void
    {
        foreach (static::arrayAccessibleCustom()[$this] as $key => $value) {
            $output[$key] = $value;
        }

        foreach ($this->sweetComputedFields() as $key => $value) {
            $output[$key] = $value;
        }
    }

    // ---

    /**
     * Returns all enum's cases (similar to ::cases() but with the ability to control by status - only active by default)
     *
     * @return array<int, static>
     */
    public static function getCases(bool $onlyActive = true): array
    {
        $output = [];

        foreach (static::cases() as $case) {
            if (! $onlyActive || $case->isOn()) {
                $output[] = $case;
            }
        }

        return $output;
    }

    /**
     * Get all cases' info based on fields / fields type and status passed (default: only active)
     *
     * @return array<string, array>
     */
    public static function getCasesInfo(SweetFields|array|string $fields = SweetFields::Basic, bool $onlyActive = true): array
    {
        return static::map(fn (SweetEnumContract $case) => $case->toArray($fields), $onlyActive);
    }

    /**
     * Returns the default enum case (if none defined than gets the first case described)
     */
    public static function getDefaultCase(): static
    {
        $default = static::DEFAULT ?? null;

        if (! is_null($default)) {
            return static::from($default->id());
        }

        return static::cases()[0];
    }

    /**
     * Returns a random case (default: only active)
     */
    public static function getRandomCase(bool $onlyActive = true): static
    {
        $cases = static::getCases($onlyActive);

        if (count($cases) < 1) {
            throw new \InvalidArgumentException($onlyActive ? 'There are no active cases to pick from' : 'There are no cases to pick from');
        }

        return $cases[rand(0, count($cases) - 1)];
    }

    // ---

    /**
     * Return an array of computed fields for passed case
     */
    protected function getComputedFields(): array
    {
        return [];
    }

    /**
     * Runs a callback for each case of enum (default: only actives)
     *
     * @param  \Closure(static $case):void  $callback
     */
    public static function foreach(\Closure $callback, bool $onlyActive = true): void
    {
        foreach (static::getCases($onlyActive) as $case) {
            $callback($case);
        }
    }

    /**
     * Maps based on enum cases and callback given (default: only actives)
     *
     * @param  \Closure(static $case):mixed  $callback
     * @return array<string, mixed>
     */
    public static function map(\Closure $callback, bool $onlyActive = true): array
    {
        $output = [];

        foreach (static::getCases($onlyActive) as $case) {
            $output[$case->id()] = $callback($case);
        }

        return $output;
    }

    /**
     * Reduces based on enum cases and callback given, starting from the initial value (default: only actives)
     *
     * @template T
     *
     * @param  \Closure(T $reduced, static $case):T  $callback
     * @param  T  $initial
     * @return T
     */
    public static function reduce(\Closure $callback, mixed $initial = null, bool $onlyActive = true): mixed
    {
        $reduced = $initial;

        foreach (static::getCases($onlyActive) as $case) {
            $reduced = $callback($reduced, $case);
        }

        return $reduced;
    }

    /**
     * Returns the cases matching the callback, or whose field equals (`===`) the value given (default: only actives)
     *
     * @param  (\Closure(static $case):bool)|string  $by  callback or field name (called as a method on each case)
     * @param  mixed  $value  value to compare the field with (ignored when `$by` is a callback)
     * @return array<int, static>
     */
    public static function filter(\Closure|string $by, mixed $value = null, bool $onlyActive = true): array
    {
        return array_values(array_filter(static::getCases($onlyActive), static::sweetCaseMatcher($by, $value)));
    }

    /**
     * Returns the first case matching the callback, or whose field equals (`===`) the value given, otherwise `null`
     * (default: only actives)
     *
     * @param  (\Closure(static $case):bool)|string  $by  callback or field name (called as a method on each case)
     * @param  mixed  $value  value to compare the field with (ignored when `$by` is a callback)
     */
    public static function find(\Closure|string $by, mixed $value = null, bool $onlyActive = true): ?static
    {
        $matcher = static::sweetCaseMatcher($by, $value);

        foreach (static::getCases($onlyActive) as $case) {
            if ($matcher($case)) {
                return $case;
            }
        }

        return null;
    }

    /**
     * Returns the cases sorted by the comparison callback (as in `usort()`) or by a field name (default: only actives)
     *
     * @param  (\Closure(static $a, static $b):int)|string  $by  comparison callback or field name (called as a method on each case)
     * @param  int  $direction  `SORT_ASC` or `SORT_DESC` (`SORT_DESC` reverses the comparison callback too)
     * @return array<int, static>
     */
    public static function sort(\Closure|string $by, int $direction = SORT_ASC, bool $onlyActive = true): array
    {
        return static::sweetSortCases(static::getCases($onlyActive), $by, $direction);
    }

    /**
     * Returns the cases matching the IDs given (unknown IDs are ignored, duplicates returned once)
     *
     * @param  iterable<string|int>  $ids  array, collection or any other iterable
     * @param  SweetOrder|(\Closure(static $a, static $b):int)|string  $orderBy  enum declaration order, order of the IDs given,
     *                                                                           comparison callback or field name
     * @param  int  $direction  `SORT_ASC` or `SORT_DESC`
     * @return array<int, static>
     */
    public static function getCasesFromIds(iterable $ids, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): array
    {
        $cases = [];

        foreach ($ids as $id) {
            if (! is_string($id) && ! is_int($id)) {
                throw new \InvalidArgumentException('IDs must be strings or integers');
            }

            try {
                $case = static::tryFrom($id);
            } catch (\TypeError) {
                $case = null; // e.g. a non-numeric string ID for an int-backed enum
            }

            if (! is_null($case) && ! in_array($case, $cases, true)) {
                $cases[] = $case;
            }
        }

        return static::sweetOrderCases($cases, $orderBy, $direction);
    }

    /**
     * Returns the IDs of the cases given (duplicates returned once)
     *
     * @param  iterable<static>  $cases  array, collection or any other iterable
     * @param  SweetOrder|(\Closure(static $a, static $b):int)|string  $orderBy  enum declaration order, order of the cases given,
     *                                                                           comparison callback or field name
     * @param  int  $direction  `SORT_ASC` or `SORT_DESC`
     * @return array<int, string>
     */
    public static function getIdsFromCases(iterable $cases, SweetOrder|\Closure|string $orderBy = SweetOrder::Enum, int $direction = SORT_ASC): array
    {
        $unique = [];

        foreach ($cases as $case) {
            if (! $case instanceof static) {
                throw new \InvalidArgumentException('Invalid enum case type');
            }

            if (! in_array($case, $unique, true)) {
                $unique[] = $case;
            }
        }

        return array_map(
            fn (self $case): string => $case->id(),
            static::sweetOrderCases($unique, $orderBy, $direction),
        );
    }

    /**
     * Returns the cases as a SweetEnumCollection (default: only actives)
     *
     * Requires the optional package `illuminate/collections`.
     *
     * @return SweetEnumCollection<int, static>
     *
     * @throws \LogicException if `illuminate/collections` is not installed
     */
    public static function collect(bool $onlyActive = true): SweetEnumCollection
    {
        // Checked before touching SweetEnumCollection: loading it without its parent class would be a fatal error
        if (! class_exists(Collection::class)) {
            throw new \LogicException('Collections require the package "illuminate/collections" (composer require illuminate/collections)');
        }

        return new SweetEnumCollection(static::getCases($onlyActive));
    }

    // ---

    /**
     * Checks if the case has the property (basic, custom, computed, or a public method without required parameters)
     *
     * @param  string  $offset
     */
    public function offsetExists(mixed $offset): bool
    {
        if (! is_string($offset) || $offset === '') {
            return false;
        }

        if ($offset === 'value' || $offset === 'name') {
            return true;
        }

        if (array_key_exists($offset, static::arrayAccessibleCustom()[$this]) || array_key_exists($offset, $this->sweetComputedFields())) {
            return true;
        }

        return static::sweetIsReadableMethod($this, $offset)
            || ($this->hasClass() && static::sweetIsReadableMethod($this->getClassInstance(), $offset));
    }

    /**
     * Returns the value of the property (`null` if the case doesn't have it), e.g. `$case['title']`
     *
     * @param  string  $offset
     */
    public function offsetGet(mixed $offset): mixed
    {
        return $this->offsetExists($offset) ? $this->sweetFieldValue($offset) : null;
    }

    /**
     * @throws \LogicException enum cases are read-only
     */
    public function offsetSet(mixed $offset, mixed $value): void
    {
        throw new \LogicException('Enum case properties are read-only');
    }

    /**
     * @throws \LogicException enum cases are read-only
     */
    public function offsetUnset(mixed $offset): void
    {
        throw new \LogicException('Enum case properties are read-only');
    }

    // ---

    private static function sweetIsReadableMethod(object $object, string $method): bool
    {
        if (! method_exists($object, $method)) {
            return false;
        }

        $rMethod = new \ReflectionMethod($object, $method);

        return $rMethod->isPublic() && ! $rMethod->isStatic() && $rMethod->getNumberOfRequiredParameters() === 0;
    }

    /**
     * @return \Closure(static $case):bool
     */
    private static function sweetCaseMatcher(\Closure|string $by, mixed $value): \Closure
    {
        if ($by instanceof \Closure) {
            return fn (self $case): bool => (bool) $by($case);
        }

        static::sweetAssertFieldName($by);

        return fn (self $case): bool => $case->sweetFieldValue($by) === $value;
    }

    /**
     * @param  array<int, static>  $cases
     * @return array<int, static>
     */
    private static function sweetOrderCases(array $cases, SweetOrder|\Closure|string $orderBy, int $direction): array
    {
        if (! $orderBy instanceof SweetOrder) {
            return static::sweetSortCases($cases, $orderBy, $direction);
        }

        static::sweetAssertSortDirection($direction);

        if ($orderBy === SweetOrder::Enum) {
            $cases = array_values(array_filter(static::cases(), fn (self $case): bool => in_array($case, $cases, true)));
        }

        return $direction === SORT_DESC ? array_reverse($cases) : $cases;
    }

    /**
     * @param  array<int, static>  $cases
     * @return array<int, static>
     */
    private static function sweetSortCases(array $cases, \Closure|string $by, int $direction): array
    {
        static::sweetAssertSortDirection($direction);

        if ($by instanceof \Closure) {
            $comparator = $by;
        } else {
            static::sweetAssertFieldName($by);

            $comparator = fn (self $a, self $b): int => static::sweetComparableValue($a->sweetFieldValue($by))
                <=> static::sweetComparableValue($b->sweetFieldValue($by));
        }

        usort($cases, $direction === SORT_DESC ? fn (self $a, self $b): int => $comparator($b, $a) : $comparator);

        return $cases;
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

    private static function sweetAssertSortDirection(int $direction): void
    {
        if ($direction !== SORT_ASC && $direction !== SORT_DESC) {
            throw new \InvalidArgumentException('Sort direction must be SORT_ASC or SORT_DESC');
        }
    }

    private static function sweetAssertFieldName(string $field): void
    {
        if ($field === '') {
            throw new \InvalidArgumentException('Field name cannot be empty');
        }
    }

    /**
     * Returns the value of a field of this case: `value` reads the backed value, anything else is called as a method
     */
    private function sweetFieldValue(string $field): mixed
    {
        if ($field === 'value') {
            return $this->value;
        }

        return $this->{$field}();
    }

    // ---

    private function getEnumCaseAttribute(): SweetCase
    {
        return static::enumCaseAttributes()[$this];
    }

    /**
     * @return \SplObjectStorage<\UnitEnum, SweetCase>
     */
    private static function enumCaseAttributes(): \SplObjectStorage
    {
        static $attributes;

        if (! isset($attributes)) {
            $attributes = new \SplObjectStorage;

            foreach ((new \ReflectionEnum(static::class))->getCases() as $rCase) {
                $rAttr = $rCase->getAttributes(SweetCase::class)[0] ?? null;

                // Cases without the attribute behave as `#[SweetCase]` (default values)
                $attributes[$rCase->getValue()] = $rAttr?->newInstance() ?? new SweetCase;
            }
        }

        return $attributes;
    }

    private static function arrayAccessibleCustom(): \SplObjectStorage
    {
        static $extras;

        if (! isset($extras)) {
            $extras = new \SplObjectStorage;

            foreach (static::cases() as $case) {
                $extras[$case] = $case->getEnumCaseAttribute()->custom;
            }
        }

        return $extras;
    }

    /**
     * Returns the computed fields, or none while they are already being computed for this case: a computed field that
     * reads a property missing on this case would otherwise compute the fields again, endlessly
     */
    private function sweetComputedFields(): array
    {
        static $computing = [];

        if (isset($computing[$this->name])) {
            return [];
        }

        $computing[$this->name] = true;

        try {
            return $this->getComputedFields();
        } finally {
            unset($computing[$this->name]);
        }
    }

    private function getCustomValue(string $key, bool $strict = false, mixed $default = null): mixed
    {
        if (! array_key_exists($key, static::arrayAccessibleCustom()[$this])) {
            $computed = $this->sweetComputedFields();

            if (isset($computed[$key])) {
                return $computed[$key];
            }

            if (! $strict) {
                return $default;
            }

            throw new \InvalidArgumentException(sprintf('No value for extra "%s" for enum case %s::%s', $key, __CLASS__, $this->name));
        }

        return static::arrayAccessibleCustom()[$this][$key] ?? $default;
    }

    public function __call(string $name, $arguments): mixed
    {
        if ($this->hasClass()) {
            $instance = $this->getClassInstance();

            if (method_exists($instance, $name) && (new \ReflectionMethod($instance, $name))->isPublic()) {
                return $instance->{$name}(...$arguments);
            }
        }

        $strict = $arguments['strict'] ?? false;
        $default = $arguments[0] ?? $arguments['default'] ?? null;

        return $this->getCustomValue($name, $strict, $default);
    }
}
