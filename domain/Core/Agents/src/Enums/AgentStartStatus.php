<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * How far the start of an agent is.
 */
#[TypeScript]
enum AgentStartStatus: string
{
    use ComparesSelf;

    case Running = 'running';
    case Finished = 'finished';
    case Failed = 'failed';
    case Abandoned = 'abandoned';
}
