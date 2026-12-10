<?php

declare(strict_types=1);

namespace App\States;

use App\Actors\Contracts\CurrentActor;
use App\States\Contracts\Work\ActorStackSessionReader;
use App\States\Contracts\Work\CallerStackTargetReader as CallerStackTargetsContract;
use App\States\Data\StackTarget;

/**
 * The stacks of the acting actor, the sessions its operation is admitted to, and the open stacks of another actor's
 * running sessions; an actor that runs no session has none.
 *
 * @deprecated
 */
final readonly class CallerStackTargetReader implements CallerStackTargetsContract
{
    public function __construct(private CurrentActor $actors, private ActorStackSessionReader $sessions) {}

    /**
     * @return list<StackTarget>
     */
    public function ofCaller(): array
    {
        $actorId = $this->actors->actor()->actorId();

        return array_map(
            fn (string $sessionId) => new StackTarget($actorId, $sessionId),
            $this->sessions->sessionsAllowedToStart(),
        );
    }
}
