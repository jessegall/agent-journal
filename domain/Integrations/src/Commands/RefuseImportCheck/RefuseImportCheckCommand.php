<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RefuseImportCheck;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Enums\CheckRefusal;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Keeps why an import gets no project.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[InternalCommand]
final readonly class RefuseImportCheckCommand extends RepositoryImportCommand
{
    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
        public CheckRefusal $reason,
    ) {}
}
