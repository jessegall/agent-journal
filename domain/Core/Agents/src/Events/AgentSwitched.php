<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * Raised when an agent switched to another driver or account.
 */
final readonly class AgentSwitched extends AgentUpdated {}
