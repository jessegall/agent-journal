<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupRepository;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Contracts\RepositoryAccountSource;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

// ----------[ Resolver Scopes ]----------

#[Scoped(SetupRun::class, [
    new IdScope(new EntryValue('command.runId')),
])]

// ----------[ Attributes ]----------

#[AtomicChildren('The clone starts in the transaction that moves the run on.')]
final readonly class ChooseSetupRepositoryHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Locked]
        private SetupRunResolver $run,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,
        private RepositoryAccountSource $repositories,

    ) {}

    /**
     * @return Generator<int, Command<mixed>, mixed, void>
     */
    public function handle(ChooseSetupRepositoryCommand $command): Generator
    {
        $run = $this->run->resolve();
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ChooseSetupRepositoryCommand::CHOSEN);

        yield $this->repositories->githubImport($command->repositoryId, $command->fullName);

        $run->enter($destination);
    }
}
