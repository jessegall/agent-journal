<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\CatchUpPacer;
use Generator;

#[Handles(RunAutomationCommand::class)]
final readonly class RunAutomationHandler extends CommandHandler
{
    public function __construct(private CatchUpPacer $pacer) {}

    /**
     * Stores the run, and has its work done once it is stored.
     *
     * @param  RunAutomationCommand  $command
     * @param  Automation  $automation
     * @return Generator<int, PerformAutomationRun, mixed, Option<AutomationRun>>
     */
    public function handle(RunAutomationCommand $command, Automation $automation): Generator
    {
        $admitted = $automation->admit($command->occurrence, $this->pacer->nextStart());

        foreach ($admitted as $run) {
            yield new PerformAutomationRun($run->id);
        }

        return $admitted;
    }
}
