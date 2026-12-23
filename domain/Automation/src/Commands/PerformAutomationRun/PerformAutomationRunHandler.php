<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Support\RunWorker;

#[Handles(PerformAutomationRunCommand::class)]
final readonly class PerformAutomationRunHandler extends CommandHandler
{
    public function __construct(private RunWorker $worker, private HistoryPruner $history) {}

    /**
     * The run with its receipt; cancelled when the automation changed or was switched off since it started, and refused
     * when its maker may no longer write where it stands.
     */
    public function handle(Automation $automation, AutomationRun $run, Actor $actor): AutomationRun
    {
        if ($run->status->isNot(RunStatus::Waiting)) {
            return $run;
        }

        if (! $automation->stillAsksFor($run)) {
            $automation->cancel($run);
            $this->history->prune($automation);

            return $run;
        }

        $execution = Execution::ofRun($automation, $run);
        $outcome = $this->worker->work($actor, $execution);

        $automation->complete($run, $outcome);
        $this->history->prune($automation);

        return $run;
    }
}
