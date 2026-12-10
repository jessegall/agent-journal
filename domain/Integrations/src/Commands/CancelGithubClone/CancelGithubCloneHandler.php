<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\CancelGithubClone;

use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\ActorScope;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;

// ----------[ Scopes ]----------

#[Scoped(GithubImport::class, new ActorScope('actor'))]

final readonly class CancelGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<GithubImport>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private GithubImportResolver $import,

    ) {}

    public function handle(CancelGithubCloneCommand $command): void
    {
        $this->import->resolve()->cancel();
    }
}
