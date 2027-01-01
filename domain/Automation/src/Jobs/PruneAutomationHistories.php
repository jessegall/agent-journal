<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Automation\Commands\PruneAutomationHistory\PruneAutomationHistoryCommand;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryLimit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Queue\Attributes\Connection;
use Illuminate\Queue\Attributes\Queue;

/**
 * Applies a reduced history count to automations even when they no longer run.
 */
#[RunEvery(5)]
#[Queue('long'), Connection('long')]
final class PruneAutomationHistories implements BusMessage, ShouldQueue
{
    private const int BATCH_SIZE = 50;

    /**
     * Prunes a batch of histories over their count.
     */
    public function handle(CommandBus $commands, HistoryLimit $history): void
    {
        $kept = $history->kept();

        $overLimit = AutomationRun::query()->historiesOver($kept)
            ->limit(self::BATCH_SIZE)
            ->pluck('automation_id');

        foreach ($overLimit as $automationId) {
            $command = new PruneAutomationHistoryCommand($automationId);

            rescue(static fn () => $commands->dispatch($command));
        }
    }
}
