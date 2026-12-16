<?php

namespace Leocello\SweetEnum\Examples\Size;

use Leocello\SweetEnum\SweetCase;
use Leocello\SweetEnum\SweetEnum;
use Leocello\SweetEnum\SweetEnumContract;

/**
 * An int-backed enum with a case without the `#[SweetCase]` attribute (`Large`)
 *
 * @method string|null label()
 * @method int|null sort() (shadowed by the static `sort()`: read it with `$size['sort']`)
 * @method string shortLabel()
 *
 * @mixin SizeCaseClass
 */
enum Size: int implements SweetEnumContract
{
    use SweetEnum;

    public const DEFAULT_CASE_CLASS = SizeCaseClass::class;

    #[SweetCase(
        label: 'Small',
        sort: 2,
    )]
    case Small = 1;

    #[SweetCase(
        title: 'Medium size',
        label: 'Medium',
        sort: 1,
    )]
    case Medium = 2;

    case Large = 3;

    /**
     * @return array<string, mixed>
     */
    protected function getComputedFields(): array
    {
        return [
            // Reads `label`, which `Large` doesn't have
            'shortLabel' => strtoupper(substr((string) $this->label(), 0, 1)),
        ];
    }
}
