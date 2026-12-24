<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PruneAutomationHistory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\HistoryPruner;

/**
 * Applies the history setting while the automation is locked.
 */
#[Handles(PruneAutomationHistoryCommand::class)]
final readonly class PruneAutomationHistoryHandler extends CommandHandler
{
    public function __construct(private HistoryPruner $history) {}

    /**
     * Removes excess settled runs.
     */
    public function handle(Automation $automation): void
    {
        $automation->keepNewestRuns($this->history->kept());
    }
}
