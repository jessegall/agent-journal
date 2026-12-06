<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\ResolvesAs;
use App\Support\Resolver\ModelResolver;

final readonly class RestartSetupHandler implements CommandHandler
{
    /**
     * @param  SetupRunResolver<SetupRun>  $run
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[ResolvesAs(ModelResolver::ONE), Bind('runId'), Locked]
        private SetupRunResolver $run,

        // ----------[ Dependencies ]----------

        private SetupCatalogue $setups,

    ) {}

    public function handle(RestartSetupCommand $command): void
    {
        $run = $this->run->resolve();
        $run->assertRevision($command->revision);
        $firstStep = $this->setups->find($run->setup_key)->firstStep();
        $run->restart($firstStep->key);
    }
}
