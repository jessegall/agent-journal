<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * Raised when the size an agent compacts at changed with that of an agent above it.
 */
final readonly class AgentInheritedSizeChanged extends AgentUpdated
{
}
