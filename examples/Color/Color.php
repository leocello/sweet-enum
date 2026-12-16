<?php

namespace Leocello\SweetEnum\Examples\Color;

use Leocello\SweetEnum\SweetCase;
use Leocello\SweetEnum\SweetEnum;
use Leocello\SweetEnum\SweetEnumContract;

/**
 * @method string hex()
 * @method array<int, int> rgb()
 */
enum Color: string implements SweetEnumContract
{
    use SweetEnum;

    const DEFAULT = self::White;

    #[SweetCase(
        hex: '#FFFFFF',
        test: null,
    )]
    case White = 'white';

    #[SweetCase(
        hex: '#000000',
        test: '',
    )]
    case Black = 'black';

    #[SweetCase(
        title: 'Red color',
        hex: '#FF0000',
    )]
    case Red = 'red';

    #[SweetCase(
        title: 'Green color',
        hex: '#00FF00',
    )]
    case Green = 'green';

    #[SweetCase(
        title: 'Blue color',
        hex: '#0000FF',
    )]
    case Blue = 'blue';

    #[SweetCase(
        title: 'Yellow color',
        isOn: false,
        hex: '#FFFF00',
    )]
    case Yellow = 'yellow';

    /**
     * @return array<string, mixed>
     */
    protected function getComputedFields(): array
    {
        return [
            'rgb' => $this->getRgb(),
        ];
    }

    /**
     * @return array<int, int>
     */
    protected function getRgb(): array
    {
        /** @var array<int, int> */
        return sscanf($this->hex(), '#%02x%02x%02x');
    }

    /**
     * @return array<int, float>
     */
    public function cmyk(): array
    {
        [$r, $g, $b] = $this->getRgb();

        $c = (255 - $r) / 255.0 * 100;
        $m = (255 - $g) / 255.0 * 100;
        $y = (255 - $b) / 255.0 * 100;
        $k = min([$c, $m, $y]);

        $c = $c - $k;
        $m = $m - $k;
        $y = $y - $k;

        return [$c, $m, $y, $k];
    }
}
