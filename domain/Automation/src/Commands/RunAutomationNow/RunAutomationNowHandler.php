<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationNow;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Data\RunNowData;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryPruner;
use Generator;

#[Handles(RunAutomationNowCommand::class)]
final readonly class RunAutomationNowHandler extends CommandHandler
{
    public function __construct(private HistoryPruner $history) {}

    /**
     * Stores the run, and has its work done once it is stored.
     *
     * @param  Automation  $automation
     * @param  RunNowData  $data
     * @return Generator<int, PerformAutomationRun, mixed, AutomationRun>
     */
    public function handle(Automation $automation, RunNowData $data): Generator
    {
        $run = $automation->runNow($data->requestKey);

        $this->history->prune($automation);

        yield new PerformAutomationRun($run->id);

        return $run;
    }
}
