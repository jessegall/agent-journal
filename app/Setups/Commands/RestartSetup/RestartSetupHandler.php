<?php

declare(strict_types=1);

namespace App\Setups\Commands\RestartSetup;

use App\Bus\Contracts\CommandHandler;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;

final readonly class RestartSetupHandler implements CommandHandler
{
    public function __construct(private SetupCatalogue $setups) {}

    public function handle(RestartSetupCommand $command): void
    {
        $run = SetupRun::findOfOwnerLocked($command->runId);
        $run->assertRevision($command->revision);
        $firstStep = $this->setups->find($run->setup_key)->firstStep();
        $run->restart($firstStep->key);
    }
}
