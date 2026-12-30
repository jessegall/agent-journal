<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Attributes\RunEvery;
use App\Engine\Options\Option;
use Domain\Automation\AutomationDomain;
use Domain\Tasks\Commands\EndTaskCheck\EndTaskCheckCommand;
use Domain\Tasks\Support\Waits\ApprovedTaskChecks;
use Domain\Tasks\Support\Waits\DueWaitClaimer;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Ends the approved checks that are a week old, or whose agent was dismissed or may not run them any more.
 */
#[RunEvery(5)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class EndTaskChecks implements BusMessage, ShouldQueue
{
    private const int BATCH_SIZE = 50;

    /**
     * Looks at up to a batch of the checks, those looked at longest ago first.
     */
    public function handle(ApprovedTaskChecks $checks, CommandBus $commands, DueWaitClaimer $claimer): void
    {
        $waits = $claimer->claim(TaskWaitTypes::APPROVED_CHECK, self::BATCH_SIZE);
        $reasons = $checks->endingsOf($waits);

        foreach ($waits as $wait) {
            foreach (Option::given($reasons[$wait->id] ?? null) as $reason) {
                $commands->dispatch(new EndTaskCheckCommand($wait->task_id, $wait->id, $reason));
            }
        }
    }
}
