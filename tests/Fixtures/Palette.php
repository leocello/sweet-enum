<?php

namespace Leocello\SweetEnum\Tests\Fixtures;

use Illuminate\Database\Eloquent\Model;
use Leocello\SweetEnum\Casts\AsSweetEnumCollection;
use Leocello\SweetEnum\Examples\Color\Color;
use Leocello\SweetEnum\Examples\Size\Size;

/**
 * Eloquent model (never saved, no database needed) to test the AsSweetEnumCollection cast
 */
class Palette extends Model
{
    protected $guarded = [];

    // String form (not `AsSweetEnumCollection::of()`) as property defaults can't call methods
    protected $casts = [
        'colors' => AsSweetEnumCollection::class.':'.Color::class,
        'sizes' => AsSweetEnumCollection::class.':'.Size::class,
    ];
}
