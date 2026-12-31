<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent stopped as its provider has no room, and is started again later.
 */
final readonly class AgentWaitsForRoom implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  string  $reason  the words of the provider
     * @param  string  $dueAt  when the next try is
     * @param  list<string>  $toldActorIds  who hears of it
     */
    public function __construct(
        public string $actorId,
        public string $reason,
        public string $dueAt,
        public array $toldActorIds,
    ) {}
}
