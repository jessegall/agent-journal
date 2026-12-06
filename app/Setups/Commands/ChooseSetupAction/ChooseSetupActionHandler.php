<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupAction;

use App\Bus\Contracts\CommandHandler;
use App\Resolvers\Setups\SetupRunResolver;
use App\Setups\SetupCatalogue;
use App\Support\Resolver\Attributes\Resolver;

final readonly class ChooseSetupActionHandler implements CommandHandler
{
    public function __construct(
        private SetupCatalogue $setups,
        #[Resolver(lock: true)]
        private SetupRunResolver $setupRunResolver,
    ) {}

    public function handle(ChooseSetupActionCommand $command): void
    {
        $run = $this->setupRunResolver->oneById($command->runId)->resolve();
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationOf($command->choice);
        $run->enter($destination);
    }
}
