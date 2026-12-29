<?php

declare(strict_types=1);

namespace Domain\Artifacts\Policies;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\StartedAgentReader;
use App\Engine\Actors\UserActorType;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Support\LinkSharer;

/**
 * Who reads an artifact, who changes and shares it, and who deletes it. It builds on no other policy.
 */
final readonly class ArtifactPolicy
{
    public function __construct(
        private StartedAgentReader $startedAgents,
        private UserActorType $users,
        private LinkSharer $sharer,
    ) {}

    /**
     * Whether the actor may read the artifact.
     */
    public function view(Actor $actor, Artifact $artifact): bool
    {
        return Artifact::query()->visibleTo($actor)->whereKey($artifact->id)->exists();
    }

    /**
     * Whether the actor may publish a version, bring one back, rename or share the artifact: the actor it belongs to,
     * an agent above that one, and its user. Who it was only shared with may not.
     */
    public function update(Actor $actor, Artifact $artifact): bool
    {
        $actorId = $actor->actorId();

        return $actorId === $artifact->actor_id
            || $actorId === $artifact->user_id
            || in_array($artifact->actor_id, $this->startedAgents->idsBelow($actorId), true);
    }

    /**
     * Whether the actor may share the artifact with anyone who has a link: any person signed in, of any artifact.
     */
    public function use(Actor $actor, Artifact $artifact): bool
    {
        return $this->sharer->isPerson($actor) && $this->users->includes($actor);
    }

    /**
     * Whether the actor may delete the artifact: only its user, never an agent.
     */
    public function delete(Actor $actor, Artifact $artifact): bool
    {
        return $actor->actorId() === $artifact->user_id && $this->users->includes($actor);
    }
}
