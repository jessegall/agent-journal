<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\TryAutomationRunAgain;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Generator;

#[Handles(TryAutomationRunAgainCommand::class)]
final readonly class TryAutomationRunAgainHandler extends CommandHandler
{
    /**
     * The run of the automation, which does its work once this is stored; work that is done is not done again.
     *
     * @param  TryAutomationRunAgainCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformAutomationRun, mixed, AutomationRun>
     */
    public function handle(TryAutomationRunAgainCommand $command, Automation $automation): Generator
    {
        $run = $automation->getRun($command->runId);

        $automation->tryAgain($run);

        yield new PerformAutomationRun($run->id)->onConnection('sync');

        return $run;
    }
}
