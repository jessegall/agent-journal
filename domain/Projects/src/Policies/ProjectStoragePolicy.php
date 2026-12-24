<?php

declare(strict_types=1);

namespace Domain\Projects\Policies;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Models\ProjectStorage;

/**
 * The files of a project are changed by whoever may change that project.
 */
final readonly class ProjectStoragePolicy
{
    public function __construct(private ProjectPolicy $projects) {}

    /**
     * Whether the actor may delete the files.
     */
    public function delete(Actor $actor, ProjectStorage $storage): bool
    {
        return $this->projects->update($actor, $storage->root);
    }
}
