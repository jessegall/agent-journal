<?php

declare(strict_types=1);

namespace App\Setups\Commands\DismissSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Support\Resolver\Attributes\Lock;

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
