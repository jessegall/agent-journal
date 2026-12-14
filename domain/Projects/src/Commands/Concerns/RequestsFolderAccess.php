<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\Concerns;

use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Models\Project;
use Generator;

/**
 * The steps that connect a folder to a project: written down, then inspected at once when it lies in the shared projects
 * folder, or asked of the server otherwise. A handler that uses it takes the folder access gateway and the shared folder.
 */
trait RequestsFolderAccess
{
    /**
     * Writes the folder down and inspects it or asks the server for it.
     *
     * @param  Project  $project
     * @param  string  $folder
     * @return Generator<int, InspectFolder, mixed, void>
     */
    private function requestFolderAccess(Project $project, string $folder): Generator
    {
        $storage = $project->connectFolder($folder);

        if ($this->sharedFolder->contains($folder)) {
            yield new InspectFolder($project->id, $storage->id);

            return;
        }

        $storage->awaitAccess($project);

        $this->requests->give($storage->id, $folder);
    }
}
