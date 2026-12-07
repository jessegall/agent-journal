<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FailGithubClone;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;

// ----------[ Scopes ]----------

#[Scoped(GithubImport::class, new PredicateScope('acrossActors'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::DriverWorker, 'repository clone')]

final readonly class FailGithubCloneHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<GithubImport>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private GithubImportResolver $import,

    ) {}

    /**
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FailGithubCloneCommand $command): void
    {
        $this->import->resolve()->fail($command->failure, $command->details);
    }
}
