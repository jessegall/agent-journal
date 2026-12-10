<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\StartGithubClone;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;

/**
 * @deprecated
 */
final readonly class StartGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<GithubImport>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private GithubImportResolver $import,

    ) {}

    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(StartGithubCloneCommand $command): void
    {
        $import = $this->import->acrossActors()->byId($command->importId)->resolve();

        $import->startCloning($command->credentialDigest);
    }
}
