<?php

declare(strict_types=1);

namespace App\Engine\Actors;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorOriginReader;
use App\Engine\Records\Exceptions\RecordMissing;
use Illuminate\Container\Attributes\Scoped;

/**
 * Says who may put an agent to work, in a chat, on a profile or on a task: the user it works for, the agents of that user
 * and the owners of the journal. A user and someone of another journal are nobody's agent, so they are open to everyone.
 */
#[Scoped]
final readonly class WorkerAccess
{
    public function __construct(
        private ActorUserReader $users,
        private UserActorType $userType,
        private ActorOriginReader $origins,
    ) {}

    /**
     * Whether the actor may put the other one to work.
     */
    public function isOpenTo(Actor $actor, string $workerId): bool
    {
        return $this->users->manages($actor, $workerId)
            || $this->userType->includesAnyOf([$workerId])
            || $this->origins->originsOf([$workerId]) !== [];
    }

    /**
     * Refuses an agent the actor may not put to work, like one that does not exist.
     *
     * @param  Actor  $actor
     * @param  string  $workerId
     * @return void
     *
     * @throws RecordMissing
     */
    public function assertOpenTo(Actor $actor, string $workerId): void
    {
        if (! $this->isOpenTo($actor, $workerId)) {
            throw RecordMissing::of(Models\Actor::class);
        }
    }
}
