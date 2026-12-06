<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Locked;

final readonly class RestartSetupHandler implements CommandHandler
{
    public function __construct(
        private SetupCatalogue $setups,
        #[Locked]
        private SetupRunResolver $setupRunResolver,
    ) {}

    public function handle(RestartSetupCommand $command): void
    {
        $run = $this->setupRunResolver->oneById($command->runId)->resolve();
        $run->assertRevision($command->revision);
        $firstStep = $this->setups->find($run->setup_key)->firstStep();
        $run->restart($firstStep->key);
    }
}
