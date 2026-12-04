<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FailGithubClone;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;

final readonly class FailGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FailGithubCloneCommand $command): void
    {
        $import = GithubImport::findLockedOfAnyone($command->importId)
            ?? throw GithubImportRefused::ended($command->importId);

        $import->fail($command->failure, $command->details);
    }
}
