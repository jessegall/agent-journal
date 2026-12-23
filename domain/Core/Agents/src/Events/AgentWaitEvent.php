<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use Domain\Core\Agents\Contracts\AgentWaitChangeEvent;

/**
 * An agent began or stopped waiting for a process.
 */
interface AgentWaitEvent extends AgentWaitChangeEvent {}
