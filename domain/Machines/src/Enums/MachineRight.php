<?php

declare(strict_types=1);

namespace Domain\Machines\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a machine may do for the journal. Each right is a key of its own.
 */
#[TypeScript]
enum MachineRight: string
{
    use ComparesSelf;

    case HostsAgents = 'hosts_agents';
    case RunsProcesses = 'runs_processes';
}
