<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupRepository;

use App\Bus\Attributes\AtomicChildren;
use App\Bus\Command;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Contracts\RepositoryAccounts;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use Generator;

#[AtomicChildren('The clone starts in the transaction that moves the run on.')]
final readonly class ChooseSetupRepositoryHandler implements CommandHandler
{
    public function __construct(private SetupCatalogue $setups, private RepositoryAccounts $repositories) {}

    /**
     * @return Generator<int, Command<mixed>, mixed, void>
     */
    public function handle(ChooseSetupRepositoryCommand $command): Generator
    {
        $run = SetupRun::findOfOwnerLocked($command->runId);
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ChooseSetupRepositoryCommand::CHOSEN);

        yield $this->repositories->githubImport($command->repositoryId, $command->fullName);

        $run->enter($destination);
    }
}
