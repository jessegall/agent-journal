<?php

declare(strict_types=1);

namespace Domain\Projects\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * Where the tests of a project may run: on the machines of its owner, or only beside the agent.
 */
enum TestsRunOn: string
{
    use ComparesSelf;

    case YourMachines = 'your_machines';
    case BesideAgent = 'beside_agent';
}
