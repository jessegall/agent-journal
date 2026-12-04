<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\AgentActivityUpdate;

final readonly class AgentHidden implements AgentActivityUpdate, AgentEvent
{
    use DefersUntilCommit;

    public function __construct(public string $agentId) {}
}
