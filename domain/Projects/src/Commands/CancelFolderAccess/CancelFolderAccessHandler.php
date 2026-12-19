<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\CancelFolderAccess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Models\Project;
use Domain\Projects\Models\ProjectStorage;
use Domain\Projects\Support\FolderAccessGateway;

#[Handles(CancelFolderAccessCommand::class)]
final readonly class CancelFolderAccessHandler extends CommandHandler
{
    public function __construct(private FolderAccessGateway $requests) {}

    /**
     * Forgets the folder and drops its request.
     */
    public function handle(CancelFolderAccessCommand $command, Project $project, ProjectStorage $storage): Project
    {
        $project->cancelFolderAccess($storage);

        $this->requests->cancel($command->storageId);

        return $project;
    }
}
