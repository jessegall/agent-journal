<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FailGithubClone;

use App\Bus\Contracts\CommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;

final readonly class FailGithubCloneHandler implements CommandHandler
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
