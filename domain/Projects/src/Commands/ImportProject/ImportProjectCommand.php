<?php

declare(strict_types=1);

namespace Domain\Projects\Commands\ImportProject;

use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Projects\Commands\ProjectCommand;
use Domain\Projects\Data\CreateProjectData;
use Domain\Projects\Resources\StorageOperationResource;

/**
 * Creates a project for the files of a repository, with the work of filling it.
 *
 * @extends ProjectCommand<StorageOperationResource>
 */
final readonly class ImportProjectCommand extends ProjectCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        public CreateProjectData $data,
    ) {}
}
