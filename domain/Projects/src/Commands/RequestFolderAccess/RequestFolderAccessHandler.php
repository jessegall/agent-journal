<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RequestFolderAccess;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\BusMessage;
use Domain\Projects\Commands\Concerns\RequestsFolderAccess;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Models\Project;
use Domain\Projects\Support\FolderAccessGateway;
use Domain\Projects\Support\SharedProjectsFolder;
use Generator;

#[Handles(RequestFolderAccessCommand::class)]
final readonly class RequestFolderAccessHandler extends CommandHandler
{
    use RequestsFolderAccess;

    public function __construct(
        private FolderAccessGateway $requests,
        private SharedProjectsFolder $sharedFolder,
    ) {}

    /**
     * Writes the folder down, then inspects one in the shared projects folder at once and requests any other from the server.
     *
     * @param  Project  $project
     * @param  RequestFolderAccessData  $data
     * @return Generator<int, BusMessage, mixed, Project>
     */
    public function handle(Project $project, RequestFolderAccessData $data): Generator
    {
        yield from $this->requestFolderAccess($project, $data->folder);

        return $project;
    }
}
