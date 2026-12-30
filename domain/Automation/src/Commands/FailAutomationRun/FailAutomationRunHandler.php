<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FailAutomationRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Automation\Data\FailureData;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Resources\AutomationRunResource;
use Domain\Automation\Support\HistoryLimit;
use Domain\Automation\Support\RunWaiterReader;

#[Handles(FailAutomationRunCommand::class)]
final readonly class FailAutomationRunHandler extends CommandHandler
{
    public function __construct(private HistoryLimit $history, private RunWaiterReader $waiters) {}

    /**
     * The run if it exists, failed for the reason unless it ended before.
     *
     * @param  FailAutomationRunCommand  $command
     * @param  Option<AutomationRun>  $run
     * @return Option<AutomationRunResource>
     */
    public function handle(FailAutomationRunCommand $command, Option $run = new None()): Option
    {
        foreach ($run as $found) {
            if ($found->status->isNot(RunStatus::Waiting) || $command->version->reject($found->version)->isDefined()) {
                continue;
            }

            $failure = FailureData::because($command->reason);

            $found->automation->fail($found, $failure, $this->history->kept(), $this->waiters);
        }

        return $run->map(static fn (AutomationRun $found): AutomationRunResource => $found->asResource());
    }
}
