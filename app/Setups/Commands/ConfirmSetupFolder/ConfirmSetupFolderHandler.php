<?php

declare(strict_types=1);

namespace App\Setups\Commands\ConfirmSetupFolder;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Projects\Commands\ConfirmProjectExportAttempt\ConfirmProjectExportAttemptCommand;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Commands\EnterSetupRun\EnterSetupRunCommand;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
final readonly class ConfirmSetupFolderHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind, Lock]
        private SetupRunResolver $run,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,

    ) {}

    /**
     * @return Generator<int, ConfirmProjectExportAttemptCommand|EnterSetupRunCommand, string, void>
     */
    public function handle(ConfirmSetupFolderCommand $command): Generator
    {
        $run = $this->run->resolve();

        $run->assertRevision($command->revision);

        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationAfter(ConfirmSetupFolderCommand::CONNECTED);

        yield new ConfirmProjectExportAttemptCommand($run->awaitedRequestId());
        yield new EnterSetupRunCommand($run->id, $destination);
    }
}
