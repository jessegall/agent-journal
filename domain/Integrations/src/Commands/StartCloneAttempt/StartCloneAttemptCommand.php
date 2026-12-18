<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartCloneAttempt;

use App\Engine\Bus\Attributes\Target;
use App\Engine\Bus\Contracts\InternalCommand;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Models\RepositoryImport;
use Domain\Integrations\Resources\RepositoryImportResource;

/**
 * Writes down the next clone attempt of an import and the token it uses for its login, before its container starts.
 *
 * @extends RepositoryImportCommand<RepositoryImportResource>
 */
final readonly class StartCloneAttemptCommand extends RepositoryImportCommand implements InternalCommand
{
    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
        public StartCloneAttemptData $data,
    ) {}
}
