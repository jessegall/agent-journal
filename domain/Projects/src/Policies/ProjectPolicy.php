<?php

declare(strict_types=1);

namespace Domain\Projects\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Models\Project;

/**
 * Projects are shared for work. Changing settings or deleting one is reserved for journal owners and actors
 * who work for the same user as the project owner. The general owned-record policy gives every user those actions
 * and treats agents of the same user differently for records owned by an agent.
 */
final readonly class ProjectPolicy
{
    public function __construct(private ActorUserReader $users) {}

    /**
     * Whether the actor may change the project's settings, such as its Docker.
     */
    public function update(Actor $actor, Project $project): bool
    {
        return $this->users->manages($actor, $project->actor_id);
    }

    /**
     * Whether the actor may work in the project, choose a folder for its work and make a backup: everyone may, as all
     * users of the journal share its projects.
     */
    public function use(Actor $actor, Project $project): bool
    {
        return true;
    }

    /**
     * Whether the actor may delete the project.
     */
    public function delete(Actor $actor, Project $project): bool
    {
        return $this->update($actor, $project);
    }
}
