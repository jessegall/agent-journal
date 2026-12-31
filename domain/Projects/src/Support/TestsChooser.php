<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use Domain\Projects\Models\Project;

/**
 * Says who chooses where the tests of a project run: the user it belongs to, signed in, never an agent.
 */
final readonly class TestsChooser
{
    public function __construct(private UserActorType $users, private ActorUserReader $owners) {}

    /**
     * Whether the actor is the user who owns the project, or for whom its owning agent works.
     */
    public function mayChoose(Actor $actor, Project $project): bool
    {
        return $this->users->includes($actor) && $this->owners->userIdOf($project->actor_id) === $actor->actorId();
    }
}
