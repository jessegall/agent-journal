<?php

declare(strict_types=1);

namespace Domain\Projects\Tests\Support;

use App\Engine\Actors\Contracts\Actor;
use Domain\Projects\Commands\AllowFolderAgents\AllowFolderAgentsCommand;
use Domain\Projects\Models\Project;

/**
 * Seeds projects in whose linked folder agents may work.
 */
trait AllowsFolderAgents
{
    use SeedsLinks;

    /**
     * A project whose folder is linked and where agents may work.
     */
    private function projectWithFolderAgents(Actor $actor): Project
    {
        [$project, $code] = $this->waitingProjectWithoutFolder($actor);

        $this->sendReport($project, $code);

        $this->dispatch(new AllowFolderAgentsCommand($project->id));

        return $project;
    }

    /**
     * The key the machine of the project asks for work with.
     */
    private function agentsKeyOf(Project $project): string
    {
        return $this->linkOf($project)->agentsKey()->get();
    }
}
