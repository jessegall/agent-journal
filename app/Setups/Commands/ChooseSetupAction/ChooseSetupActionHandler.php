<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupAction;

use App\Bus\Attributes\Atomic;
use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Commands\EnterSetupRun\EnterSetupRunCommand;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

#[Atomic]
final readonly class ChooseSetupActionHandler implements CommandHandler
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
     * @return Generator<int, EnterSetupRunCommand, mixed, void>
     */
    public function handle(ChooseSetupActionCommand $command): Generator
    {
        $run = $this->run->resolve();

        $run->assertRevision($command->revision);

        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationOf($command->choice);

        yield new EnterSetupRunCommand($run->id, $destination);
    }
}
