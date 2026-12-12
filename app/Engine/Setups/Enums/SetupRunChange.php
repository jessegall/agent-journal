<?php

declare(strict_types=1);

namespace App\Engine\Setups\Enums;

/**
 * What happened to a setup run: a step was reached, or the setup was skipped, finished or restarted.
 */
enum SetupRunChange: string
{
    case Step = 'step';
    case Skip = 'skip';
    case Complete = 'complete';
    case Restart = 'restart';
}
