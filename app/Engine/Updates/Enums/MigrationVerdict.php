<?php

declare(strict_types=1);

namespace App\Engine\Updates\Enums;

/**
 * What a migration means for the installed version while it runs.
 */
enum MigrationVerdict
{
    case RunsBeside;
    case HoldsByChoice;
    case NotShown;
    case WritesAValue;
}
