<?php

declare(strict_types=1);

namespace App\Agents\Events;

use App\Agents\AgentEntity;
use App\States\Contracts\Events\Event;

/**
 * Something happened to an agent itself, apart from its sessions: its first message, its dispatch of a subagent.
 */
interface AgentEvent extends AgentEntity, Event {}
