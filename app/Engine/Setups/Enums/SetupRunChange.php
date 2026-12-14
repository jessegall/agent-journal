<?php

declare(strict_types=1);

namespace App\Engine\Setups\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * What happened to a setup run: a step was reached, or the setup was skipped, finished or restarted.
 */
enum SetupRunChange: string
{
    use ComparesSelf;
    case Step = 'step';
    case Skip = 'skip';
    case Complete = 'complete';
    case Restart = 'restart';
}
