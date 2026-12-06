<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartGithubClone;

use App\Support\Resolver\Attributes\Resolver;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class StartGithubCloneHandler extends IntegrationCommandHandler
{
    public function __construct(#[Resolver] private GithubImportResolver $githubImportResolver) {}

    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(StartGithubCloneCommand $command): void
    {
        $import = $this->githubImportResolver->ofAnyone($command->importId)->optional()->resolve()->getOrElse(null)
            ?? throw GithubImportRefused::ended($command->importId);

        $import->startCloning($command->credentialDigest);
    }
}
