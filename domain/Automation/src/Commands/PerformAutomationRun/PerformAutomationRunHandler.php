<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PerformAutomationRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Dto\Execution;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\ActionRegistry;

#[Handles(PerformAutomationRunCommand::class)]
final readonly class PerformAutomationRunHandler extends CommandHandler
{
    public function __construct(private ActionRegistry $actions) {}

    /**
     * The run with its receipt; cancelled when the automation changed or was switched off since it started.
     */
    public function handle(Automation $automation, AutomationRun $run): AutomationRun
    {
        if ($run->status->isNot(RunStatus::Waiting)) {
            return $run;
        }

        if (! $automation->stillAsksFor($run)) {
            $automation->cancel($run);

            return $run;
        }

        $execution = Execution::ofRun($automation, $run);
        $outcome = $this->actions->actionOf($automation->action->key)->perform($execution);

        $automation->complete($run, $outcome);

        return $run;
    }
}
