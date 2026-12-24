<?php

declare(strict_types=1);

namespace Domain\Chat\Enums;

use App\Engine\Domains\Concerns\ComparesSelf;

/**
 * How far a change of an agent's account, model or effort is.
 */
enum AgentChangeState: string
{
    use ComparesSelf;

    // Chosen, and used from the next turn on.
    case Queued = 'queued';

    // The turn that uses it starts.
    case Starting = 'starting';

    // The agent runs on it.
    case Ready = 'ready';

    // The turn that was to use it could not start.
    case Failed = 'failed';
}
