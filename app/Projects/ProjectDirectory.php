<?php

declare(strict_types=1);

namespace App\Projects;

use App\Projects\Contracts\ProjectDirectory as ProjectDirectoryContract;
use App\Projects\Data\ProjectData;
use App\Projects\Models\Project;

/**
 * The journal's projects as a browser may choose them, read from the project rows, and the folder an agent with no
 * project works in.
 */
final readonly class ProjectDirectory implements ProjectDirectoryContract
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
        return array_map(
            fn (Project $project) => ProjectData::from([
                'id' => $project->id,
                'key' => $project->key,
                'label' => $project->label,
            ]),
            Project::findListed(),
        );
    }

    public function scratchFolderDescription(): string
    {
        return self::SCRATCH_FOLDER;
    }
}
