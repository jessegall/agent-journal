<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\PassImportCheck;

use App\Engine\Bus\Attributes\Atomic;
use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\RepositoryPreviewData;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Makes the project of an import that passed its check.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[Atomic]
#[InternalCommand]
final readonly class PassImportCheckCommand extends RepositoryImportCommand
{
    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
        public RepositoryPreviewData $preview,
    ) {}
}
