<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\RunAutomation;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Options\Option;
use Domain\Automation\Data\OccurrenceData;
use Domain\Automation\Jobs\PerformAutomationRun;
use Domain\Automation\Models\Automation;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\MissedTimeLimits;
use Generator;

#[Handles(RunAutomationCommand::class)]
final readonly class RunAutomationHandler extends CommandHandler
{
    public function __construct(private MissedTimeLimits $limits) {}

    /**
     * Stores the run, and has its work done once it is stored.
     *
     * @param  Automation  $automation
     * @param  OccurrenceData  $occurrence
     * @return Generator<int, PerformAutomationRun, mixed, Option<AutomationRun>>
     */
    public function handle(Automation $automation, OccurrenceData $occurrence): Generator
    {
        $admitted = $automation->admit($occurrence, $this->limits->nextStart());

        foreach ($admitted as $run) {
            yield new PerformAutomationRun($run->id);
        }

        return $admitted;
    }
}
