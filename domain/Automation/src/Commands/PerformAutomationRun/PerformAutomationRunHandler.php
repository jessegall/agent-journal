<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\Trigger;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Enums\ReachDecision;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\AutomationAccess;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Support\RunWorker;
use Domain\Automation\Support\TriggerRegistry;
use Generator;

#[Handles(PerformAutomationRunCommand::class)]
final readonly class PerformAutomationRunHandler extends CommandHandler
{
    public function __construct(
        private RunWorker $worker,
        private HistoryPruner $history,
        private AutomationAccess $access,
        private TriggerRegistry $triggers,
    ) {}

    /**
     * The run with its receipt; cancelled when the automation changed or was switched off since it started, and refused
     * when its maker may no longer write where it stands.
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

        $callerHasAccess = $this->access->callerHasAccess($command->callerActorId, $automation);

        if (! $automation->stillAsksFor($run) || ! $callerHasAccess || ! $this->reaches($automation, $run)) {
            $automation->cancel($run);
            $this->history->prune($automation);

            return $run;
        }

        $allowed = $this->isAllowed($automation);
        $needsDecision = $automation->decision === ReachDecision::None && $this->access->needsDecision($automation);

        if (! $allowed || $needsDecision) {
            $failure = FailureData::because(__('automation.refused.unavailable_reach'));
            $automation->lostReach($needsDecision);
            $automation->fail($run, $failure);
            $this->history->prune($automation);

            return $run;
        }

        $work = $this->worker->work($actor, $automation, $run, $command->origin);

        if ($work instanceof Job) {
            yield $work;

            return $run;
        }

        foreach ($work as $outcome) {
            $automation->complete($run, $outcome);
            $this->history->prune($automation);
        }

        return $run;
    }

    /** Whether the profile and any approval still let the automation do its work. */
    private function isAllowed(Automation $automation): bool
    {
        if ($automation->reach()->leavesHome() || $automation->approver_actor_id->isDefined()) {
            return $this->access->originalActorsHaveAccess($automation);
        }

        return $this->access->profileAllowsWork($automation);
    }

    /** Whether the event subject still belongs to the rule's place. */
    private function reaches(Automation $automation, AutomationRun $run): bool
    {
        if ($run->cause->isNot(RunCause::Event)) {
            return true;
        }

        $place = $automation->reach()->listeningPlace();

        foreach ($run->event_subject->map(RecordReference::fromText(...)) as $subject) {
            foreach ($automation->event_key as $key) {
                return $this->triggers->find($key)
                    ->filter(static fn (Trigger $trigger): bool => $trigger->reaches($place, $subject))
                    ->isDefined();
            }
        }

        return false;
    }
}
