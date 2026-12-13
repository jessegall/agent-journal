<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartCloneAttempt;

use App\Engine\Bus\Attributes\Target;
use Domain\Integrations\Commands\RepositoryImportCommand;
use Domain\Integrations\Data\StartCloneAttemptData;
use Domain\Integrations\Models\RepositoryImport;

/**
 * Writes down the next clone attempt of an import and the token it asks for its login with, before its container starts.
 */
final readonly class StartCloneAttemptCommand extends RepositoryImportCommand
{
    public function __construct(
        #[Target(RepositoryImport::class)]
        public string $importId,
        public StartCloneAttemptData $data,
    ) {}
}
