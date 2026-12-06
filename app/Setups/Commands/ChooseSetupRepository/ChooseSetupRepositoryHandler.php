<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupRepository;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Contracts\RepositoryAccounts;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

#[AtomicChildren('The clone starts in the transaction that moves the run on.')]
final readonly class ChooseSetupRepositoryHandler implements CommandHandler
{
    public function __construct(
        private SetupCatalogue $setups,
        private RepositoryAccounts $repositories,
        #[Resolver(lock: true)]
        private SetupRunResolver $setupRunResolver,
    ) {}

    /**
     * @return Generator<int, Command<mixed>, mixed, void>
     */
    public function handle(ChooseSetupRepositoryCommand $command): Generator
    {
        $run = $this->setupRunResolver->oneById($command->runId)->resolve();
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ChooseSetupRepositoryCommand::CHOSEN);

        yield $this->repositories->githubImport($command->repositoryId, $command->fullName);

        $run->enter($destination);
    }
}
