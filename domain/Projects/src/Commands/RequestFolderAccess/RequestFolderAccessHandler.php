<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RequestFolderAccess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\FolderAccessGateway;
use Domain\Projects\Support\SharedProjectsFolder;
use Generator;

#[Handles(RequestFolderAccessCommand::class)]
final readonly class RequestFolderAccessHandler extends CommandHandler
{
    public function __construct(
        private FolderAccessGateway $requests,
        private SharedProjectsFolder $sharedFolder,
    ) {}

    /**
     * Writes the folder down, then inspects one in the shared projects folder at once and asks the server for any other.
     *
     * @param  RequestFolderAccessCommand  $command
     * @param  Project  $project
     * @param  RequestFolderAccessData  $data
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(RequestFolderAccessCommand $command, Project $project, RequestFolderAccessData $data): Generator
    {
        $storage = $project->connectFolder($data->folder);

        if ($this->sharedFolder->contains($data->folder)) {
            yield new InspectFolder($command->projectId, $storage->id);

            return $project;
        }

        $storage->awaitAccess($project);

        $this->requests->give($storage->id, $data->folder);

        return $project;
    }
}
