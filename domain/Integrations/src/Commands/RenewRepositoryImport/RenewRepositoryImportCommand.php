<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RenewRepositoryImport;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Concerns\HasAuthenticatedActor;
use App\Engine\Bus\Contracts\AuthenticatedCommand;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\RenewRepositoryImportData;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Makes the import of the newest commit of the same branch, for new work that fills the project.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[InternalCommand]
final readonly class RenewRepositoryImportCommand extends RepositoryImportCommand implements AuthenticatedCommand
{
    use HasAuthenticatedActor;

    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
        public RenewRepositoryImportData $data,
    ) {}
}
