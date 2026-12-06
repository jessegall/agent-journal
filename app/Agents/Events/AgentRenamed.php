<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Bus\Results\DefersUntilCommit;
use App\Http\Navigation\Contracts\ClientUpdate;

final readonly class AgentRenamed implements AgentEvent, ClientUpdate
{
    use DefersUntilCommit;

    public function __construct(public string $agentId) {}
}
