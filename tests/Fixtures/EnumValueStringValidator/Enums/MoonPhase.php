<?php

declare(strict_types=1);

namespace Tests\Fixtures\EnumValueStringValidator\Enums;

enum MoonPhase: string
{
    case Full = 'full';
    case New = 'new';
}
