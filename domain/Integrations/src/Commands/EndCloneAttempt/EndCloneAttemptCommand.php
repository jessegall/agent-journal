<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\EndCloneAttempt;

use App\Engine\Bus\Attributes\InternalCommand;
use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Ends the login of the clone attempt of an import, once its container ended.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
#[InternalCommand]
final readonly class EndCloneAttemptCommand extends RepositoryImportCommand
{
    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
    ) {}
}
