<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\Concerns;

use Domain\Projects\Data\ConnectProjectFolderData;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Generator;

/**
 * The steps that connect a folder to a project: written down, then inspected at once when it lies in the shared projects
 * folder, or requested from the server otherwise. A handler that uses it takes the folder access gateway and the shared
 * folder.
 */
trait RequestsFolderAccess
{
    /**
     * Writes the folder down and inspects it or requests it from the server.
     *
     * @param  Project  $project
     * @param  string  $folder
     * @return Generator<int, InspectFolder, mixed, void>
     */
    private function requestFolderAccess(Project $project, string $folder): Generator
    {
        $data = ConnectProjectFolderData::from(['folder' => $folder]);
        $storage = $project->connectFolder($this->sharedFolder->availability(), $data);

        yield from $this->requestAccessTo($project, $storage, $folder);
    }

    /**
     * Inspects a folder in the shared projects folder at once and requests any other from the server.
     *
     * @param  Project  $project
     * @param  ProjectStorage  $storage
     * @param  string  $folder
     * @return Generator<int, InspectFolder, mixed, void>
     */
    private function requestAccessTo(Project $project, ProjectStorage $storage, string $folder): Generator
    {
        if ($this->sharedFolder->contains($folder)) {
            yield new InspectFolder($project->id, $storage->id);

            return;
        }

        $storage->awaitAccess($project);

        $this->requests->give($storage->id, $folder);
    }
}
