<?php

declare(strict_types=1);

namespace App\Setups\Commands\DismissSetup;

use App\Bus\Contracts\CommandHandler;
use App\Setups\Models\SetupRun;

final readonly class DismissSetupHandler implements CommandHandler
{
    public function handle(DismissSetupCommand $command): void
    {
        $run = SetupRun::findOfOwnerLocked($command->runId);
        $run->assertRevision($command->revision);
        $run->dismiss();
    }
}
