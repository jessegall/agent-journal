<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Support\Resolver\Attributes\Locked;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;

final readonly class CancelGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<GithubImport>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private GithubImportResolver $import,

    ) {}

    public function handle(CancelGithubCloneCommand $command): void
    {
        $owner = $command->dispatchedBy();
        $import = $this->import->ownedByWithId($owner, $command->importId)->resolve();
        $import->cancel();
    }
}
