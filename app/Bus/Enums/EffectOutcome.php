<?php

declare(strict_types=1);

namespace App\Bus\Enums;

enum EffectOutcome
{
    case Committed;
    case RolledBack;
    case Unknown;
}
