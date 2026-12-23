<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Records\RecordReference;
use Domain\Automation\Contracts\Trigger;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Enums\RunCause;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryPruner;
use Domain\Automation\Support\RunWorker;
use Domain\Automation\Support\TriggerRegistry;

#[Handles(PerformAutomationRunCommand::class)]
final readonly class PerformAutomationRunHandler extends CommandHandler
{
    public function __construct(
        private RunWorker $worker,
        private HistoryPruner $history,
        private TriggerRegistry $triggers,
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

        if (! $automation->stillAsksFor($run) || ! $this->reaches($automation, $run)) {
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

    /** Whether the event subject still belongs to the rule's place. */
    private function reaches(Automation $automation, AutomationRun $run): bool
    {
        if ($run->cause->isNot(RunCause::Event)) {
            return true;
        }

        $place = $automation->placeReference();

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
