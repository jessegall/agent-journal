<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RequestFolderAccess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\FolderAccessGateway;

#[Handles(RequestFolderAccessCommand::class)]
final readonly class RequestFolderAccessHandler extends CommandHandler
{
    public function __construct(private FolderAccessGateway $requests) {}

    /**
     * Writes the folder down and asks the server for it.
     */
    public function handle(Project $project, RequestFolderAccessData $data): Project
    {
        $storage = $project->requestFolderAccess($data->folder);

        $this->requests->give($storage->id, $data->folder);

        return $project;
    }
}
