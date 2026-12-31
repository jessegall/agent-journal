<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ActionRegistry;
use Domain\Automation\Support\ApprovalAccess;
use Domain\Automation\Support\HistoryLimit;
use Domain\Automation\Support\ReachAccess;
use Domain\Automation\Support\RunWaiterReader;
use Domain\Automation\Support\RunWorker;
use Domain\Automation\Support\ServiceRegistry;
use Domain\Automation\Support\AutomationTriggers;
use Domain\Automation\Support\WorkAccess;
use Generator;

#[Handles(PerformAutomationRunCommand::class)]
final readonly class PerformAutomationRunHandler extends CommandHandler
{
    public function __construct(
        private RunWorker $worker,
        private HistoryLimit $history,
        private ReachAccess $reachAccess,
        private WorkAccess $workAccess,
        private ApprovalAccess $approvalAccess,
        private AutomationTriggers $triggers,
        private ServiceRegistry $services,
        private ActionRegistry $actions,
        private RunWaiterReader $waiters,
    ) {}

    /**
     * The run with its receipt; cancelled when the automation changed or was switched off since it started, refused
     * when its maker may no longer write where it stands, and failed when an integration it uses has no sign-in.
     *
     * @param  PerformAutomationRunCommand  $command
     * @param  Automation  $automation
     * @param  AutomationRun  $run
     * @param  Actor  $actor
     * @return Generator<int, Job, mixed, AutomationRun>
     */
    public function handle(
        PerformAutomationRunCommand $command,
        Automation $automation,
        AutomationRun $run,
        Actor $actor,
    ): Generator {
        if ($run->status->isNot(RunStatus::Waiting) || $command->version->reject($run->version)->isDefined()) {
            return $run;
        }

        $callerHasAccess = $this->reachAccess->callerHasAccess($automation, $command->callerActorId);

        if (! $automation->stillAsksFor($run) || ! $callerHasAccess || ! $this->reaches($automation, $run)) {
            $automation->cancel($run, $this->history->kept(), $this->waiters);

            return $run;
        }

        $allowed = $this->workAccess->allows($automation);
        $needsDecision = $this->needsDecision($automation);

        if (! $allowed || $needsDecision) {
            $failure = FailureData::because(__('automation.refused.unavailable_reach'));

            $automation->lostReach($needsDecision);

            $automation->fail($run, $failure, $this->history->kept(), $this->waiters);

            return $run;
        }

        foreach ($this->services->obstaclesOf($automation->services(), $automation->homeReference()) as $obstacle) {
            $failure = FailureData::because($obstacle);

            $automation->fail($run, $failure, $this->history->kept(), $this->waiters);

            return $run;
        }

        $work = $this->worker->work($actor, $automation, $run, $command->origin);

        if ($work instanceof Job) {
            yield $work;

            return $run;
        }

        foreach ($work as $outcome) {
            $automation->complete($run, $outcome, $this->history->kept(), $this->waiters);
        }

        return $run;
    }

    /**
     * Whether the current reach needs a decision the automation has never had.
     *
     * @param  Automation  $automation
     * @return bool
     */
    private function needsDecision(Automation $automation): bool
    {
        return $automation->decision->is(ReachDecision::None) && $this->approvalAccess->needsDecision($automation);
    }

    /**
     * Whether the event subject still belongs to the rule's place; what happens to an agent has none to lose.
     */
    private function reaches(Automation $automation, AutomationRun $run): bool
    {
        if ($run->cause->isNot(RunCause::Event)) {
            return true;
        }

        foreach ($automation->event_key as $key) {
            if (in_array($key, $this->triggers->agentKeys(), true)) {
                return true;
            }
        }

        $reach = $automation->reach($this->actions);
        $place = $reach->listeningPlace();

        foreach ($run->event_subject->map(RecordReference::fromText(...)) as $subject) {
            foreach ($automation->event_key as $key) {
                return $this->triggers->reaches($key, $place, $subject);
            }
        }

        return false;
    }
}
