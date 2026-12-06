<?php

declare(strict_types=1);

namespace App\Http\Projects;

use App\Projects\Data\ProjectData;
use App\Projects\Models\Project;
use App\Resolvers\Projects\ProjectResolver;
use App\Support\Resolver\Attributes\Resolver;

/**
 * The journal's projects as a browser may choose them, read from the project rows, and the folder an agent with no
 * project works in.
 */
final readonly class ProjectChoiceReader
{
    /**
     * Where an agent with no project works.
     */
    private const string SCRATCH_FOLDER = 'An empty folder of its own, in its container.';

    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ProjectResolver $project,

    ) {}

    public function isListed(string $id): bool
    {
        foreach ($this->listed() as $project) {
            if ($project->id === $id) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<ProjectData>
     */
    public function listed(): array
    {
        $projects = $this->project->listed()->many()->resolve()->values()->all();

        $listed = ProjectData::collect($projects);

        return array_values($listed);
    }

    public function scratchFolderDescription(): string
    {
        return self::SCRATCH_FOLDER;
    }
}
