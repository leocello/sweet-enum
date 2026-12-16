<?php

namespace Leocello\SweetEnum;

#[\Attribute]
class SweetCase
{
    public readonly ?string $caseClass;

    public readonly ?string $title;

    public readonly bool $isOn;

    /** @var array<string, mixed> */
    public readonly array $custom;

    public function __construct(
        ?string $caseClass = null,
        ?string $title = null,
        bool $isOn = true,
        mixed ...$custom
    ) {
        $this->caseClass = $caseClass;
        $this->title = $title;
        $this->isOn = $isOn;
        /** @var array<string, mixed> $custom custom properties are named arguments */
        $this->custom = $custom;
    }
}
