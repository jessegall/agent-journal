<?php

declare(strict_types=1);

namespace App\Agents\Contracts;

use App\Agents\AgentEntity;
use App\Agents\Events\AgentEvent;
use App\Records\Contracts\RecordChanged;

/**
 * A fact about a restart of an agent's running session, which changes the restart's own record.
 */
interface AgentRestartEvent extends AgentEntity, AgentEvent, RecordChanged
{
    public string $restartId { get; }

    public string $agentId { get; }
}
