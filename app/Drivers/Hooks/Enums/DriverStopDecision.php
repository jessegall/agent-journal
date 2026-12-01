<?php

declare(strict_types=1);

namespace App\Drivers\Hooks\Enums;

enum DriverStopDecision: string
{
    case Block = 'block';
}
