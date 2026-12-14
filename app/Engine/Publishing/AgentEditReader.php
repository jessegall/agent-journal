<?php

declare(strict_types=1);

namespace App\Engine\Publishing;

use App\Engine\Actors\ActorResolver;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Publishing\Models\RemovedText;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Reads which texts of the agents' files an agent wrote or removed last, which wait for a user's review before they
 * publish by themselves.
 */
final readonly class AgentEditReader
{
    public function __construct(private ActorResolver $actors, private UserActorType $users) {}

    /**
     * Whether the actor who changed a text is no user; a text nobody is known to have changed counts as a user's.
     *
     * @param  Option<string>  $actorId
     * @return bool
     */
    public function isAgentEdit(Option $actorId): bool
    {
        return $actorId->flatMap($this->actors->findActor(...))->filter($this->isNoUser(...))->isDefined();
    }

    /**
     * The keys of the texts whose last removal was an agent's.
     *
     * @return list<string>
     */
    public function removedKeys(): array
    {
        $lastRemovals = RemovedText::query()->oldestFirst()->get()->keyBy('key');

        return $lastRemovals->filter($this->isAgentRemoval(...))->keys()->map(strval(...))->values()->all();
    }

    /**
     * Whether an agent removed the text.
     */
    private function isAgentRemoval(RemovedText $removed): bool
    {
        return $this->isAgentEdit(new Some($removed->actor_id));
    }

    /**
     * Whether the actor is not a user.
     */
    private function isNoUser(Actor $actor): bool
    {
        return ! $this->users->includes($actor);
    }
}
