<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\RequestFolderAccess;

use App\Engine\Bus\Attributes\Target;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\RequestFolderAccessData;
use Domain\Projects\Models\Project;

/**
 * Requests that the server give the Docker of the agents a folder of the owner for the project.
 */
final readonly class RequestFolderAccessCommand extends ProjectCommand
{
    public function __construct(
        #[Target(Project::class)]
        public string $projectId,
        public RequestFolderAccessData $data,
    ) {}
}
