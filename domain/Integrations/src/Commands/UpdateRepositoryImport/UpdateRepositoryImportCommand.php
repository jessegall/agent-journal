<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\UpdateRepositoryImport;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\UpdateRepositoryImportData;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Marks an import cloned or failed.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class UpdateRepositoryImportCommand extends RepositoryImportCommand
{
    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
        public UpdateRepositoryImportData $data,
    ) {}
}
