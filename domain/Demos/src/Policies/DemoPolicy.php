<?php

declare(strict_types=1);

namespace Domain\Demos\Policies;

use App\Authorization\Authorize;
use App\Authorization\Policy;
use App\Authorization\RecordAuthorizer;
use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Attributes\DecidesForUsers;
use App\Engine\Actors\Contracts\Actor;
use Domain\Demos\Models\Demo;
use Domain\Projects\Contracts\ProjectsApi;
use Domain\Projects\Models\Project;

/**
 * A demo follows its project: every user may look at it, and who manages the project starts, stops and deletes it.
 */
#[DecidesForUsers]
final readonly class DemoPolicy
{
    public function __construct(
        private ProjectsApi $projects,
        private ActorUserReader $users,
        private RecordAuthorizer $authorizer,
    ) {}

    /**
     * Whether the actor may see it and open it: who may work in its project.
     */
    public function view(Actor $actor, Demo $demo): bool
    {
        return $this->authorizer->allows($actor, new Policy(Project::class, Authorize::Use), $demo->project_id);
    }

    /**
     * Whether the actor may start or stop it.
     */
    public function update(Actor $actor, Demo $demo): bool
    {
        return $this->projects->findById($demo->project_id)
            ->filter(fn ($project): bool => $this->users->manages($actor, $project->actorId))
            ->isDefined();
    }

    /**
     * Whether the actor may delete it.
     */
    public function delete(Actor $actor, Demo $demo): bool
    {
        return $this->update($actor, $demo);
    }
}
