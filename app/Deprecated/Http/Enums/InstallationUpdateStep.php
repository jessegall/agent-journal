<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where the updater is with a commit, as the update bar shows it: building its images, installing them, restarting
 * the services, done, or failed in one of the three.
 *
 * @deprecated
 */
#[TypeScript]
enum InstallationUpdateStep: string
{
    case Building = 'building';
    case Installing = 'installing';
    case Restarting = 'restarting';
    case Done = 'done';
    case FailedBuilding = 'failed-building';
    case FailedInstalling = 'failed-installing';
    case FailedRestarting = 'failed-restarting';
}
