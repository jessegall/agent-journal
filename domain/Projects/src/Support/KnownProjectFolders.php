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
     * {@inheritDoc}
     */
    #[Override]
    public function folders(): array
    {
        $folders = [ProjectFolderSource::FOLDER, WorktreeLayout::WORKTREES_FOLDER.'/*'];

        foreach (Project::query()->with('link')->get() as $project) {
            $folders = [...$folders, ...$project->linkedFolder()];
        }

        return array_values(array_unique($folders));
    }
}
