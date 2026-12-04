<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;

/**
 * An agent was deleted: it leaves every list, while its row and history stay for the records that name it.
 */
final readonly class AgentDeleted implements AgentActivityUpdate, AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $agentId) {}
}
