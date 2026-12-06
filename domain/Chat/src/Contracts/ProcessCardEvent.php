<?php

declare(strict_types=1);

namespace Domain\Chat\Contracts;

use Domain\Chat\ChatEntity;
use Domain\Chat\Events\ChatEvent;

/**
 * A fact about how a run shows in the conversation it started from: every event of that subject implements it, so a
 * listener typed on it receives them all.
 */
interface ProcessCardEvent extends ChatEntity, ChatEvent
{
    public string $runId { get; }
}
