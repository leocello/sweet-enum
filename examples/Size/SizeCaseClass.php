<?php

namespace Leocello\SweetEnum\Examples\Size;

use Leocello\SweetEnum\SweetCaseClass;

class SizeCaseClass extends SweetCaseClass
{
    public function isBiggerThan(Size $size): bool
    {
        return $this->case->value > $size->value;
    }

    /**
     * Internal helper: must not shadow the `label` custom property of the enum
     */
    protected function label(): string
    {
        return 'internal';
    }
}
