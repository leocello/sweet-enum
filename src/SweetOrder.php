<?php

namespace Leocello\SweetEnum;

enum SweetOrder
{
    case Enum; // cases in the order they are declared in the enum
    case Given; // cases in the order they were given (e.g. order of the IDs passed)
}
