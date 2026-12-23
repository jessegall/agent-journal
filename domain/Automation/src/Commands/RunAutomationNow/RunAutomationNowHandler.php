<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomationNow;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CauseChain;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Enums\RunStatus;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Generator;

#[Handles(RunAutomationNowCommand::class)]
final readonly class RunAutomationNowHandler extends CommandHandler
{
    public function __construct(private CauseChain $chain) {}

    /**
     * Stores the run, and has its work done once it is stored.
     *
     * @param  RunAutomationNowCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformAutomationRun, mixed, AutomationRun>
     */
    public function handle(RunAutomationNowCommand $command, Automation $automation): Generator
    {
        $run = $automation->runNow($command->data->requestKey, $command->version, $this->chain->current());

        if ($run->status->is(RunStatus::Waiting)) {
            yield new PerformAutomationRun($run->id)->onConnection('sync');
        }

        return $run;
    }
}
