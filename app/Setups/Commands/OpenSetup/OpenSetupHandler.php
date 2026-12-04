<?php

declare(strict_types=1);

namespace App\Setups\Commands\OpenSetup;

use App\Bus\Contracts\CommandHandler;
use App\Setups\Models\SetupRun;

final readonly class OpenSetupHandler implements CommandHandler
{
    public function handle(OpenSetupCommand $command): void
    {
        $run = SetupRun::findOfOwnerLocked($command->runId);
        $run->assertRevision($command->revision);
        $run->open();
    }
}
