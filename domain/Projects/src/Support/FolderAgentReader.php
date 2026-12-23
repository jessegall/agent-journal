<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Options\Option;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectFolderAgent;
use Illuminate\Container\Attributes\Scoped;

/**
 * Finds the agents that work in a folder on a user's machine, each read once in a request: nearly every agent works in
 * none, and many parts of a request need to know.
 */
#[Scoped]
final class FolderAgentReader
{
    /**
     * What was found of each actor so far, by its id.
     *
     * @var array<string, Option<ProjectFolderAgent>>
     */
    private array $found = [];

    /**
     * The actor's place in a machine's folder; none for one that works in none.
     *
     * @param  string  $actorId
     * @return Option<ProjectFolderAgent>
     */
    public function findOfActor(string $actorId): Option
    {
        return $this->found[$actorId] ??= ProjectFolderAgent::queryUnder(Project::query())
            ->forActorId($actorId)
            ->option();
    }

    /**
     * Forgets what was found of the actor, as it now works in another place.
     */
    public function forget(string $actorId): void
    {
        unset($this->found[$actorId]);
    }
}
