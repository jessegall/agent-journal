<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\ChooseSetupAction;

use App\Deprecated\Bus\Attributes\Atomic;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Commands\EnterSetupRun\EnterSetupRunCommand;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\SetupCatalogue;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Setups\Commands\ChooseSetupAction\ChooseSetupActionCommand;

/**
 * @deprecated
 */
#[Atomic]
final readonly class ChooseSetupActionHandler implements CommandHandler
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
     * @return Generator<int, EnterSetupRunCommand, mixed, void>
     */
    public function handle(ChooseSetupActionCommand $command): Generator
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->assertRevision($command->revision);

        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationOf($command->choice);

        yield new EnterSetupRunCommand($run->id, $destination);
    }
}
