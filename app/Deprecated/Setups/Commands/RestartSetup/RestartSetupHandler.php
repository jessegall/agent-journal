<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Commands\RestartSetup;

use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Resolvers\Setups\SetupRunResolver;
use App\Deprecated\Setups\Models\SetupRun;
use App\Deprecated\Setups\SetupCatalogue;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Setups\Commands\RestartSetup\RestartSetupCommand;

/**
 * @deprecated
 */
final readonly class RestartSetupHandler implements CommandHandler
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

    public function handle(RestartSetupCommand $command): void
    {
        $run = $this->run->byId($command->runId)->resolve();

        $run->assertRevision($command->revision);

        $firstStep = $this->setups->find($run->setup_key)->firstStep();

        $run->restart($firstStep->key);
    }
}
