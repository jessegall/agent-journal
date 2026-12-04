<?php

declare(strict_types=1);

namespace App\Setups\Commands\ChooseSetupAction;

use App\Bus\Contracts\CommandHandler;
use App\Setups\Models\SetupRun;
use App\Setups\SetupCatalogue;

final readonly class ChooseSetupActionHandler implements CommandHandler
{
    public function __construct(private SetupCatalogue $setups) {}

    public function handle(ChooseSetupActionCommand $command): void
    {
        $run = SetupRun::findOfOwnerLocked($command->runId);
        $run->assertRevision($command->revision);
        $step = $this->setups->find($run->setup_key)->step($run->step_key);
        $destination = $step->destinationOf($command->choice);
        $run->enter($destination);
    }
}
