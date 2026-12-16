<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a project folder's own Docker is: off, given to a container, or stopped with its data kept.
 */
enum ProjectDockerState: string
{
    use ComparesSelf;

    case Off = 'off';
    case Starting = 'starting';
    case Stopped = 'stopped';
}
