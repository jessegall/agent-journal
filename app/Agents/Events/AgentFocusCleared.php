<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\Work\AgentFocusEvent;
use App\Bus\Results\DefersUntilCommit;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Contracts\Identifiable;

/**
 * An agent's focus on the record named was taken away.
 */
final readonly class AgentFocusCleared implements AgentEvent, AgentFocusEvent
{
    use DefersUntilCommit;

    public RecordIdentity $focused;

    public function __construct(public string $agentId, Identifiable $focused)
    {
        $this->focused = RecordIdentity::of($focused);
    }
}
