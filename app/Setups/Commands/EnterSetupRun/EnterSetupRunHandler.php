<?php

declare(strict_types=1);

namespace App\Setups\Commands\EnterSetupRun;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;

/**
 * Makes the one change of the setup run its command names.
 */
final readonly class EnterSetupRunHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('setupRunId'), Lock]
        private SetupRunResolver $run,

    ) {}

    public function handle(EnterSetupRunCommand $command): void
    {
        $setupRun = $this->run->resolve();

        $setupRun->enter($command->stepKey);
    }
}
