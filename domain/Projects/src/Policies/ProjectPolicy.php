<?php

declare(strict_types=1);

namespace Domain\Projects\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Models\Project;

/**
 * Who may change a project's settings: the person it belongs to, an agent working for that person, also when
 * another agent of that person made it, or an owner of the journal.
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
