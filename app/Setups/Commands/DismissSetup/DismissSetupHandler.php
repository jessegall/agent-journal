<?php

declare(strict_types=1);

namespace App\Setups\Commands\DismissSetup;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Support\Resolver\Attributes\Resolver;

final readonly class DismissSetupHandler implements CommandHandler
{
    public function __construct(#[Resolver(lock: true)]
        private SetupRunResolver $setupRunResolver) {}

    public function handle(DismissSetupCommand $command): void
    {
        $run = $this->setupRunResolver->oneById($command->runId)->resolve();
        $run->assertRevision($command->revision);
        $run->dismiss();
    }
}
