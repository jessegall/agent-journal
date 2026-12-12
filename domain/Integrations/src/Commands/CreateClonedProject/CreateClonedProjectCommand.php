<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CreateClonedProject;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Projects\Data\CreateProjectData;

/**
 * Creates the project of a cloned repository import and records it on the import.
 */
final readonly class CreateClonedProjectCommand extends RepositoryImportCommand implements AuthenticatedCommand
{
    public function __construct(
        #[AuthenticatedActor]
        public string $authenticatedActorId,
        #[Target(RepositoryImport::class)]
        public string $importId,
        public CreateProjectData $data,
    ) {}
}
