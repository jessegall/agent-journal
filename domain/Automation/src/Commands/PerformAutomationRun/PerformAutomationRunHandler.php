<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Support\RunWorker;

#[Handles(PerformAutomationRunCommand::class)]
final readonly class PerformAutomationRunHandler extends CommandHandler
{
    public function __construct(
        private RunWorker $worker,
        private HistoryPruner $history,
        private AutomationAccess $access,
    ) {}

    /**
     * The run with its receipt; cancelled when the automation changed or was switched off since it started, and refused
     * when its maker may no longer write where it stands.
     */
    public function handle(
        PerformAutomationRunCommand $command,
        Automation $automation,
        AutomationRun $run,
        Actor $actor,
    ): AutomationRun {
        if ($run->status->isNot(RunStatus::Waiting)) {
            return $run;
        }

        $callerHasAccess = $this->access->callerHasAccess($command->callerActorId, $automation);

        if (! $automation->stillAsksFor($run) || ! $callerHasAccess) {
            $automation->cancel($run);
            $this->history->prune($automation);

            return $run;
        }

        $allowed = $automation->reach()->leavesHome() || $automation->approver_actor_id->isDefined()
            ? $this->access->originalActorsHaveAccess($automation)
            : $this->access->profileAllowsWork($automation);

        if (! $allowed) {
            $automation->lostReach();
            $automation->fail($run, FailureData::because(__('automation.refused.unavailable_reach')));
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
