<?php

declare(strict_types=1);

namespace App\Drivers\Enums;

enum PruneTrigger
{
    case Startup;
    case Periodic;
}
