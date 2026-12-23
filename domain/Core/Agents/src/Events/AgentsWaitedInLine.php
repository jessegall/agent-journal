<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * Two agents or more of one chat wait in line for a place to run a process.
 */
final readonly class AgentsWaitedInLine implements BusMessage
{
    /**
     * @param  string  $actorId  the main agent of the chat, which started the others
     * @param  string  $inboxId
     * @param  int  $minutes  how long they have waited together
     * @param  string  $warning  who waits, and what holds the places
     */
    public function __construct(
        public string $actorId,
        public string $inboxId,
        public int $minutes,
        public string $warning,
    ) {}
}
