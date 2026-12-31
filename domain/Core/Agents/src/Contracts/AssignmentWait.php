<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use Domain\Core\Agents\Messages;
use Illuminate\Container\Attributes\Bind;
use Illuminate\Container\Attributes\Scoped;

/**
 * Says whether an agent waits for something, such as a child agent at work.
 */
#[Scoped]
#[Bind(Messages\AssignmentWait::class)]
interface AssignmentWait
{
    /**
     * Whether the agent waits in the work of the inbox for a command, for an answer it asked for there, or for a child
     * agent of its own that is at work.
     */
    public function isWaiting(string $inboxId, string $actorId): bool;

    /**
     * Whether a child agent the agent started is at work, or waits for a command.
     */
    public function hasWorkingChild(string $actorId): bool;

    /**
     * Whether the agent waits there and no user reads along, so its words are written in no inbox.
     */
    public function keepsWordsBack(string $inboxId, string $actorId): bool;
}
