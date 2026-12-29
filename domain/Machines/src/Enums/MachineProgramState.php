<?php

declare(strict_types=1);

namespace Domain\Machines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * The result of fetching one version of the machine program.
 */
enum MachineProgramState: string
{
    use ComparesSelf;

    case Fetching = 'fetching';
    case Kept = 'kept';
    case Refused = 'refused';
}
