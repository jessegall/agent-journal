<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\FinishCheck;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Generator;

/**
 * Records a check and queues its action if the check started failing.
 */
#[Handles(FinishCheckCommand::class)]
final readonly class FinishCheckHandler extends CommandHandler
{
    /**
     * @param  FinishCheckCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformAutomationRun, mixed, void>
     */
    public function handle(FinishCheckCommand $command, Automation $automation): Generator
    {
        $runs = $automation->finishCheck($command->attempt, $command->version, $command->result, $command->manual);

        foreach ($runs as $run) {
            yield new PerformAutomationRun($run->id);
        }
    }
}
