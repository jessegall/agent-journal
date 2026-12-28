<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Automation\Commands\StartDueCheck\StartDueCheckCommand;
use Domain\Automation\Enums\AutomationStatus;
use Domain\Automation\Enums\TriggerType;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\CheckExecutions;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Queues a bounded round of checks whose interval or recovery time has arrived.
 */
#[RunEvery(1)]
final class StartDueChecks implements BusMessage, ShouldQueue
{
    /**
     * Starts each due check independently.
     */
    public function handle(CommandBus $commands, CheckExecutions $executions): void
    {
        $executions->prune();

        $checks = Automation::query()
            ->where('status', AutomationStatus::On)
            ->where('trigger->type', TriggerType::Check->value)
            ->where('check_at', '<=', now())
            ->oldest('check_at')
            ->limit(50)
            ->get();

        foreach ($checks as $automation) {
            $command = new StartDueCheckCommand($automation->id);

            rescue(static fn () => $commands->dispatch($command));
        }
    }
}
