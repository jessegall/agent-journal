<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ReconnectProjectStorage;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Data\ReconnectProjectStorageData;
use Domain\Projects\Jobs\InspectFolder;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\FolderAccessGateway;
use Domain\Projects\Support\SharedProjectsFolder;
use Generator;

#[Handles(ReconnectProjectStorageCommand::class)]
final readonly class ReconnectProjectStorageHandler extends CommandHandler
{
    public function __construct(
        private FolderAccessGateway $requests,
        private SharedProjectsFolder $sharedFolder,
    ) {}

    /**
     * Takes the folder again, then inspects one in the shared projects folder at once and requests any other from the server.
     *
     * @param  ReconnectProjectStorageCommand  $command
     * @param  Project  $project
     * @param  ProjectStorage  $storage
     * @param  ReconnectProjectStorageData  $data
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(
        ReconnectProjectStorageCommand $command,
        Project $project,
        ProjectStorage $storage,
        ReconnectProjectStorageData $data,
    ): Generator {
        $project->reconnectStorage($storage, $this->sharedFolder->availability(), $data);

        if ($this->sharedFolder->contains($data->folder)) {
            yield new InspectFolder($command->projectId, $command->storageId);

            return $project;
        }

        $storage->awaitAccess($project);

        $this->requests->give($command->storageId, $data->folder);

        return $project;
    }
}
