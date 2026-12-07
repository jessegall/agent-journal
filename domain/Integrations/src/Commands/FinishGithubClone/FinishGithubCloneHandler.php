<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\FinishGithubClone;

use App\Bus\Attributes\Atomic;
use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Projects\Commands\ConnectProjectFolder\ConnectProjectFolderCommand;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Exceptions\GithubImportRefused;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use Generator;

// ----------[ Scopes ]----------

#[Scoped(GithubImport::class, new PredicateScope('acrossActors'))]

// ----------[ Attributes ]----------

#[Atomic]
#[RunContext(CommandEntry::DriverWorker, 'repository clone')]

final readonly class FinishGithubCloneHandler extends IntegrationCommandHandler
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
     * @return Generator<int, ConnectProjectFolderCommand, null, void>
     *
     * @throws GithubImportRefused when the clone has ended
     */
    public function handle(FinishGithubCloneCommand $command): Generator
    {
        $import = $this->import->resolve();

        $import->finish();

        $label = basename($import->full_name);

        yield new ConnectProjectFolderCommand($import->export_id, $label);
    }
}
