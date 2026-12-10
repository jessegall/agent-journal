<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\EnterSetupRun;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Setups\Commands\EnterSetupRun\EnterSetupRunCommand;

/**
 * Makes the one change of the setup run its command names.
 *
 * @deprecated
 */
final readonly class EnterSetupRunHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SetupRunResolver $run,

    ) {}

    public function handle(EnterSetupRunCommand $command): void
    {
        $setupRun = $this->run->byId($command->setupRunId)->resolve();

        $setupRun->enter($command->stepKey);
    }
}
