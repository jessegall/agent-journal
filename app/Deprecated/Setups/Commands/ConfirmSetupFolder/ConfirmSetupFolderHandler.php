<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\ConfirmSetupFolder;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Commands\EnterSetupRun\EnterSetupRunCommand;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\SetupCatalogue;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Setups\Commands\ConfirmSetupFolder\ConfirmSetupFolderCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class ConfirmSetupFolderHandler implements CommandHandler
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

    ) {}

    /**
     * @return Generator<int, ConfirmProjectExportAttemptCommand|EnterSetupRunCommand, string, void>
     */
    public function handle(ConfirmSetupFolderCommand $command): Generator
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->assertRevision($command->revision);

        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ConfirmSetupFolderCommand::CONNECTED);

        yield new ConfirmProjectExportAttemptCommand($run->awaitedRequestId());
        yield new EnterSetupRunCommand($run->id, $destination);
    }
}
