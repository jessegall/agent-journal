<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a project folder's own Docker is: off, in use by an agent's container, or stopped with its data kept.
 */
enum ProjectDockerState: string
{
    use ComparesSelf;

    case Off = 'off';
    case Running = 'running';
    case Stopped = 'stopped';
}
