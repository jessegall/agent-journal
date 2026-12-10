<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\DismissSetup;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Setups\Commands\DismissSetup\DismissSetupCommand;

/**
 * @deprecated
 */
final readonly class DismissSetupHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SetupRunResolver $run,

    ) {}

    public function handle(DismissSetupCommand $command): void
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->assertRevision($command->revision);
        $run->dismiss();
    }
}
