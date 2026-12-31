<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * Raised when the account was chosen that an agent goes on with once its program starts again, or that choice was undone.
 */
final readonly class AgentAccountChosen extends AgentUpdated {}
