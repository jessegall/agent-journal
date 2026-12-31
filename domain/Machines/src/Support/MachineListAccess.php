<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Sessions\Contracts\CurrentRun;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Core\Agents\Contracts\PrivateTurns;
use Domain\Machines\Exceptions\MachineRefused;

/**
 * The machines are listed only to a turn whose words stayed with their user and that user's agents.
 */
final readonly class MachineListAccess
{
    public function __construct(private PrivateTurns $turns, private CurrentRun $run) {}

    /**
     * Refuses an agent whose turn counts for a chat with anyone else.
     */
    public function require(Actor $actor, string $ownerId): void
    {
        foreach ($this->run->origin() as $origin) {
            $this->requirePrivate($actor, $ownerId, $origin);
        }
    }

    /**
     * Refuses a turn that words of anyone outside the owner's agents can have reached.
     */
    private function requirePrivate(Actor $actor, string $ownerId, RunOrigin $origin): void
    {
        if (! $this->turns->isPrivateTo($ownerId, $actor->actorId(), $origin->runId)) {
            throw MachineRefused::sharedChat();
        }
    }
}
