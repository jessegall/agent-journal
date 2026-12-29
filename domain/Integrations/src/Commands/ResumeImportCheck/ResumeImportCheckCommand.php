<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\ResumeImportCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Picks up the check of an import whose worker did not end it.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[InternalCommand]
final readonly class ResumeImportCheckCommand extends RepositoryImportCommand
{
    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
    ) {}
}
