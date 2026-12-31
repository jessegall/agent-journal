<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Events;

use App\Engine\Bus\Contracts\BusMessage;

/**
 * An agent stopped because another one did, and goes on when that one goes on.
 */
final readonly class AgentStoppedWithAnother implements BusMessage
{
    /**
     * @param  string  $actorId
     * @param  string  $stopperActorId
     * @param  list<string>  $actorIds  both of them
     */
    public function __construct(
        public string $actorId,
        public string $stopperActorId,
        public array $actorIds,
    ) {}
}
