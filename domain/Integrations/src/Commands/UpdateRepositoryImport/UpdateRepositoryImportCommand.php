<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryImport;

use App\Engine\Bus\Attributes\AuthenticatedActor;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Models\RepositoryImport;
use PhpOption\Option;

/**
 * Marks an import cloned or failed, or gives a cloned import the project it became.
 */
final readonly class UpdateRepositoryImportCommand extends RepositoryImportCommand
{
    /**
     * @param  Option<string>  $projectId  the project a cloned import became; none until it has one
     */
    public function __construct(
        #[AuthenticatedActor]
        public string $actorId,
        #[Target(RepositoryImport::class)]
        public string $importId,
        public UpdateRepositoryImportData $data,
        public Option $projectId,
    ) {}
}
