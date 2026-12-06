<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class RecordGithubCloneProgressHandler extends IntegrationCommandHandler
{
    public function handle(RecordGithubCloneProgressCommand $command): bool
    {
        $import = GithubImportResolver::ofAnyone($command->importId)->optional()->resolve()->getOrElse(null);

        return $import !== null && $import->recordProgress($command->progress);
    }
}
