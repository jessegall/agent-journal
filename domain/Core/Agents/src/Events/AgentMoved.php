<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * Raised when an agent moved to another account.
 */
final readonly class AgentMoved extends AgentUpdated {}
