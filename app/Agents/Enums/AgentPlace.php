<?php

declare(strict_types=1);

namespace App\Agents\Enums;

use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Where an agent runs: in a container of the agent image as the installation arranges, or on the machine itself, with
 * its own command line, logins and tools.
 */
#[TypeScript]
enum AgentPlace: string
{
    case Container = 'container';
    case Machine = 'machine';
}
