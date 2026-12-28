<?php

declare(strict_types=1);

namespace Domain\Automation\Commands\PruneAutomationHistory;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use Domain\Automation\Models\Automation;
use Domain\Automation\Support\HistoryLimit;

/**
 * Deletes the runs of the automation that the history setting no longer keeps.
 */
#[Handles(PruneAutomationHistoryCommand::class)]
final readonly class PruneAutomationHistoryHandler extends CommandHandler
{
    public function __construct(private HistoryLimit $history) {}

    /**
     * Removes excess settled runs.
     */
    public function handle(Automation $automation): void
    {
        $automation->keepNewestRuns($this->history->kept());
    }
}
