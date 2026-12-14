<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumComparisonValidator;

enum Light: string
{
    case On = 'on';
    case Off = 'off';
}
