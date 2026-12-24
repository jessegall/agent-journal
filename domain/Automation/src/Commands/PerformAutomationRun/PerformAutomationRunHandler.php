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
use Domain\Automation\Support\ServiceRegistry;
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
        private ServiceRegistry $services,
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

        $callerHasAccess = $this->access->callerHasAccess($command->callerActorId, $automation);

        if (! $automation->stillAsksFor($run) || ! $callerHasAccess || ! $this->reaches($automation, $run)) {
            $automation->cancel($run);

            $automation->keepNewestRuns($this->history->kept());

            return $run;
        }

        $allowed = $this->isAllowed($automation);
        $needsDecision = $this->needsDecision($automation);

        if (! $allowed || $needsDecision) {
            $failure = FailureData::because(__('automation.refused.unavailable_reach'));

            $automation->lostReach($needsDecision);

            $automation->fail($run, $failure);

            $automation->keepNewestRuns($this->history->kept());

            return $run;
        }

        foreach ($this->services->obstaclesOf($automation->services(), $automation->homeReference()) as $obstacle) {
            $automation->fail($run, FailureData::because($obstacle));

            $automation->keepNewestRuns($this->history->kept());

            return $run;
        }

        $work = $this->worker->work($actor, $automation, $run, $command->origin);

        if ($work instanceof Job) {
            yield $work;

            return $run;
        }

        foreach ($work as $outcome) {
            $automation->complete($run, $outcome);

            $automation->keepNewestRuns($this->history->kept());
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
        return $automation->decision->is(ReachDecision::None) && $this->access->needsDecision($automation);
    }

    /**
     * Whether the profile and any approval still let the automation do its work.
     */
    private function isAllowed(Automation $automation): bool
    {
        $reach = $automation->reach();
        $isApproved = $automation->approver_actor_id->isDefined();

        if ($isApproved || $reach->leavesHome() || $reach->check->isDefined()) {
            return $this->access->originalActorsHaveAccess($automation);
        }

        return $this->access->profileAllowsWork($automation);
    }

    /**
     * Whether the event subject still belongs to the rule's place.
     */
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
