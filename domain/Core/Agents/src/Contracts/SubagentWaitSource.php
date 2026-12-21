<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Contracts\BusMessage;

/**
 * A domain that tracks an answer a subagent is waiting for.
 */
interface SubagentWaitSource
{
    /**
     * Whether an answer from a user is still owed to this agent in its assignment inbox.
     */
    public function waitsForUser(Actor $agent, string $inboxId): bool;

    /**
     * The events that can change whether a user still owes an answer.
     *
     * @return list<class-string<BusMessage>>
     */
    public function reloadSignals(): array;
}
