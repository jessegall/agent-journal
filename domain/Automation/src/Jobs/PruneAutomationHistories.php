<?php

declare(strict_types=1);

namespace Domain\Automation\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Automation\Commands\PruneAutomationHistory\PruneAutomationHistoryCommand;
use Domain\Automation\Models\AutomationRun;
use Domain\Automation\Support\HistoryPruner;
use Illuminate\Contracts\Queue\ShouldQueue;

/** Applies a reduced history count to automations even when they no longer run. */
#[RunEvery(5)]
final class PruneAutomationHistories implements BusMessage, ShouldQueue
{
    /**
     * The batch size.
     */
    private const int BATCH_SIZE = 50;

    /** Prunes a batch of histories over their count. */
    public function handle(CommandBus $commands, HistoryPruner $history): void
    {
        $overLimit = AutomationRun::query()->ended()
            ->groupBy('automation_id')
            ->havingRaw('count(*) > ?', [$history->kept()])
            ->orderBy('automation_id')
            ->limit(self::BATCH_SIZE)
            ->pluck('automation_id');

        foreach ($overLimit as $automationId) {
            $command = new PruneAutomationHistoryCommand($automationId);

            rescue(static fn () => $commands->dispatch($command));
        }
    }
}
