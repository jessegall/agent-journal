<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\OpenSetup;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Setups\Commands\OpenSetup\OpenSetupCommand;

/**
 * @deprecated
 */
final readonly class OpenSetupHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private SetupRunResolver $run,

    ) {}

    public function handle(OpenSetupCommand $command): void
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->assertRevision($command->revision);
        $run->open();
    }
}
