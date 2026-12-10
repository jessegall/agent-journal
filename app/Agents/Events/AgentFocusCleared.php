<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\Contracts\Work\AgentFocusEvent;
use App\Models\Support\Contracts\Identifiable;
use App\Support\Data\RecordIdentity;

/**
 * An agent's focus on the record named was taken away.
 *
 * @deprecated
 */
final readonly class AgentFocusCleared implements AgentEvent, AgentFocusEvent
{
    public RecordIdentity $focused;

    public function __construct(public string $agentId, Identifiable $focused)
    {
        $this->focused = RecordIdentity::of($focused);
    }
}
