<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Lock;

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
