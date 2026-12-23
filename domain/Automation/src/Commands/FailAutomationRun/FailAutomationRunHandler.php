<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FailAutomationRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryPruner;

#[Handles(FailAutomationRunCommand::class)]
final readonly class FailAutomationRunHandler extends CommandHandler
{
    public function __construct(private HistoryPruner $history) {}

    /**
     * The run, failed for the reason unless it ended before.
     */
    public function handle(FailAutomationRunCommand $command, Automation $automation, AutomationRun $run): AutomationRun
    {
        if ($run->status->is(RunStatus::Waiting) && $command->version->reject($run->version)->isEmpty()) {
            $automation->fail($run, FailureData::because($command->reason));

            $automation->keepNewestRuns($this->history->kept());
        }

        return $run;
    }
}
