<?php

declare(strict_types=1);

namespace Domain\Projects\Mcp\Tools\Concerns;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\CurrentActor;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectFolderAgent;

/** Offers a machine's folder tools to agents with a folder there. */
trait RegistersForFolderAgents
{
    /** Whether the current agent works in a folder on a machine. */
    public function shouldRegister(CurrentActor $current): bool
    {
        return $current->acting()->filter(self::isFolderAgent(...))->isDefined();
    }

    /** Whether the actor is an agent in a folder on a machine. */
    private static function isFolderAgent(Actor $actor): bool
    {
        return ProjectFolderAgent::queryUnder(Project::query())->forActor($actor)->exists();
    }
}
