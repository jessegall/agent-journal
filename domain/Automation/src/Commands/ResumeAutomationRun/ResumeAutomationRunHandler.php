<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\ResumeAutomationRun;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Sessions\Contracts\CurrentRun;
use Domain\Automation\Jobs\PerformAutomationRun;
use Generator;

#[Handles(ResumeAutomationRunCommand::class)]
final readonly class ResumeAutomationRunHandler extends CommandHandler
{
    public function __construct(private CurrentRun $currentRun) {}

    /**
     * Does the work at once when the turn it was asked in is still the live one.
     *
     * @param  ResumeAutomationRunCommand  $command
     * @return Generator<int, PerformAutomationRun>
     */
    public function handle(ResumeAutomationRunCommand $command): Generator
    {
        foreach ($this->currentRun->origin()->filter($command->origin->equals(...)) as $live) {
            yield PerformAutomationRun::inTurn($command->runId, $live, $command->version);
        }
    }
}
