<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

/**
 * A subagent was taken out of the lists.
 */
final readonly class SubagentDismissed extends AgentUpdated {}
