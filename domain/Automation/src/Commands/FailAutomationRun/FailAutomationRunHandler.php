<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FailAutomationRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;

#[Handles(FailAutomationRunCommand::class)]
final readonly class FailAutomationRunHandler extends CommandHandler
{
    /**
     * The run, failed for the reason unless it ended before.
     */
    public function handle(FailAutomationRunCommand $command, Automation $automation, AutomationRun $run): AutomationRun
    {
        if ($run->status->is(RunStatus::Waiting)) {
            $automation->fail($run, FailureData::because($command->reason));
        }

        return $run;
    }
}
