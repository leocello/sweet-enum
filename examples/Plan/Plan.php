<?php

namespace Leocello\SweetEnum\Examples\Plan;

use Leocello\SweetEnum\SweetCase;
use Leocello\SweetEnum\SweetEnum;
use Leocello\SweetEnum\SweetEnumContract;

/**
 * An enum where every case is inactive (retired plans kept for legacy data)
 */
enum Plan: string implements SweetEnumContract
{
    use SweetEnum;

    #[SweetCase(
        isOn: false,
    )]
    case Starter = 'starter';

    #[SweetCase(
        isOn: false,
    )]
    case Pro = 'pro';
}
