<?php

declare(strict_types=1);

namespace Domain\Projects\Support;

use App\Engine\Projects\Contracts\ProjectFolderList;
use Domain\Projects\Models\Project;
use Override;

/**
 * The folders projects are linked to on the machines of users, and those they have in the container of an agent.
 */
final readonly class KnownProjectFolders implements ProjectFolderList
{
    /**
     * How many linked projects are read, those that changed last first: every page shows these folders.
     */
    private const int MOST_LINKED = 200;

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function folders(): array
    {
        $folders = [ProjectFolderSource::FOLDER, WorktreeLayout::WORKTREES_FOLDER.'/*'];

        $linked = Project::query()->linkedToFolder()->with('link')->latest('updated_at')->limit(self::MOST_LINKED)->get();

        foreach ($linked as $project) {
            $folders = [...$folders, ...$project->linkedFolder()];
        }

        return array_values(array_unique($folders));
    }
}
