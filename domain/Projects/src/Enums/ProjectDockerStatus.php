<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a project folder's own Docker is: off, in use by an agent's container, stopped with its data kept, or refused because the folder
 * holds a journal link key.
 */
enum ProjectDockerStatus: string
{
    use ComparesSelf;

    case Off = 'off';
    case Running = 'running';
    case Stopped = 'stopped';
    case Refused = 'refused';
}
