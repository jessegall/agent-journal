<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\ProjectChoices as ProjectChoicesContract;
use App\Projects\Data\ProjectData;
use App\Projects\Models\Project;

/**
 * The journal's projects as a browser may choose them, read from the project rows, and the folder an agent with no
 * project works in.
 */
final readonly class ProjectChoices implements ProjectChoicesContract
{
    /**
     * Where an agent with no project works.
     */
    private const string SCRATCH_FOLDER = 'An empty folder of its own, in its container.';

    public function isListed(string $id): bool
    {
        foreach ($this->listed() as $project) {
            if ($project->id === $id) {
                return true;
            }
        }

        return false;
    }

    public function listed(): array
    {
        return array_values(ProjectData::collect(Project::findListed()));
    }

    public function scratchFolderDescription(): string
    {
        return self::SCRATCH_FOLDER;
    }
}
