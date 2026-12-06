<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FailGithubClone;

use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class FailGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FailGithubCloneCommand $command): void
    {
        $import = GithubImportResolver::ofAnyone($command->importId)->optional()->resolve()->getOrElse(null)
            ?? throw GithubImportRefused::ended($command->importId);

        $import->fail($command->failure, $command->details);
    }
}
