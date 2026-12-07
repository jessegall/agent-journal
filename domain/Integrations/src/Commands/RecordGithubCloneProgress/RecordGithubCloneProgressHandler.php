<?php

declare(strict_types=1);

namespace Domain\Integrations\Commands\RecordGithubCloneProgress;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use Domain\Integrations\Commands\Support\IntegrationCommandHandler;
use Domain\Integrations\Models\GithubImport;
use Domain\Integrations\Resolvers\GithubImportResolver;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(GithubImport::class, new PredicateScope('acrossActors'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::DriverWorker, 'repository clone')]

final readonly class RecordGithubCloneProgressHandler extends IntegrationCommandHandler
{
    /**
     * @param  GithubImportResolver<Option<GithubImport>>  $import
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind, Lock]
        private GithubImportResolver $import,

    ) {}

    public function handle(RecordGithubCloneProgressCommand $command): bool
    {
        $import = $this->import->resolve();

        return $import->isDefined() && $import->get()->recordProgress($command->progress);
    }
}
