<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Resolver;

final readonly class RestartSetupHandler implements CommandHandler
{
    public function __construct(
        private SetupCatalogue $setups,
        #[Resolver(lock: true)]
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
