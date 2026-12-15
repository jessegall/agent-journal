<?php

declare(strict_types=1);

namespace Domain\Projects\Http\Resolvers;

use Domain\Projects\Data\LinkCommandData;
use Domain\Projects\Data\SetupProjectData;
use Domain\Projects\Models\Project;
use Illuminate\Http\Request;

/**
 * The project the command way is connecting, read from the session.
 */
final readonly class SetupProjectResolver
{
    public function __construct(private Request $request) {}

    /**
     * The project being connected; not found before the command way made one.
     */
    public function project(): Project
    {
        $setupProject = SetupProjectData::fromSession($this->request->session());
        $projectId = $setupProject->map(static fn (SetupProjectData $kept): string => $kept->projectId)->getOrElse('');

        return Project::query()->findOrFail($projectId);
    }

    /**
     * The command that links the folder of the project being connected, or what stands in its place once its code is
     * used or gone.
     */
    public function linkCommand(): LinkCommandData
    {
        return LinkCommandData::from($this->project());
    }

    /**
     * Whether the folder of the project being connected is linked.
     */
    public function isLinked(): bool
    {
        return $this->project()->isLinked();
    }
}
