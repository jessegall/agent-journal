<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartGithubClone;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class StartGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(StartGithubCloneCommand $command): void
    {
        $import = GithubImportResolver::ofAnyone($command->importId)->optional()->resolve()->getOrElse(null)
            ?? throw GithubImportRefused::ended($command->importId);

        $import->startCloning($command->credentialDigest);
    }
}
