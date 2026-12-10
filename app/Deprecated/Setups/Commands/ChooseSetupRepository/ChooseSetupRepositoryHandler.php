<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\ChooseSetupRepository;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Command;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Contracts\RepositoryAccountSource;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Commands\EnterSetupRun\EnterSetupRunCommand;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\SetupCatalogue;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Setups\Commands\ChooseSetupRepository\ChooseSetupRepositoryCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class ChooseSetupRepositoryHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SetupRunResolver $run,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,
        private RepositoryAccountSource $repositories,

    ) {}

    /**
     * @return Generator<int, Command<mixed>|EnterSetupRunCommand, mixed, void>
     */
    public function handle(ChooseSetupRepositoryCommand $command): Generator
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->assertRevision($command->revision);

        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ChooseSetupRepositoryCommand::SELECTED);

        yield $this->repositories->importRepository($command->repositoryId, $command->fullName);
        yield new EnterSetupRunCommand($run->id, $destination);
    }
}
