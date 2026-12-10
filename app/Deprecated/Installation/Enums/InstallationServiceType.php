<?php

declare(strict_types=1);

namespace App\Deprecated\Installation\Enums;

/**
 * Whether an installation service keeps running or is a step that runs once.
 *
 * @deprecated
 */
enum InstallationServiceType: string
{
    case Service = 'service';
    case Step = 'step';
}
