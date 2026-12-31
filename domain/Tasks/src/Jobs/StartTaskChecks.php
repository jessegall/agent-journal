<?php

declare(strict_types=1);

namespace Domain\Tasks\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Automation\AutomationDomain;
use Domain\Tasks\Models\Task;
use Domain\Tasks\Models\TaskWait;
use Domain\Tasks\Support\Waits\TaskWaitTypes;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues a round of task checks while a task waits on one, so the line for long work stays quiet otherwise.
 */
#[RunEvery(5)]
#[RequiresOptionalDomain(AutomationDomain::class)]
final class StartTaskChecks implements BusMessage, ShouldQueue
{
    /**
     * Queues the round when there is a check to run.
     */
    public function handle(Dispatcher $jobs): void
    {
        $hasChecks = TaskWait::queryUnder(Task::query())
            ->where('type', TaskWaitTypes::CHECK)
            ->where('is_met', false)
            ->exists();

        if ($hasChecks) {
            $jobs->dispatch(new RunTaskChecks());
        }
    }
}
