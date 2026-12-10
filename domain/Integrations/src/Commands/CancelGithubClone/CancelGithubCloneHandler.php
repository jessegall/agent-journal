<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Deprecated\Support\Resolver\Attributes\Lock;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;

/**
 * @deprecated
 */
final readonly class CancelGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<GithubImport>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private GithubImportResolver $import,

    ) {}

    public function handle(CancelGithubCloneCommand $command): void
    {
        $this->import->ownedBy($command->actor())->byId($command->importId)->resolve()->cancel();
    }
}
