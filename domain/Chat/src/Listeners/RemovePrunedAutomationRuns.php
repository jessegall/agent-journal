<?php

declare(strict_types=1);

namespace Domain\Chat\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\AutomationDomain;
use Domain\Automation\Events\AutomationHistoryPruned;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\Commands\RemoveRecordMarks\RemoveRecordMarksCommand;
use Domain\Core\Inboxes\Models\Inbox;

/** Removes the chat lines for runs that were pruned from an automation. */
#[DisplayOnly]
#[RequiresOptionalDomain(AutomationDomain::class)]
final readonly class RemovePrunedAutomationRuns
{
    public function __construct(private CommandBus $commands) {}

    /** Removes the pruned runs' references from their home chat. */
    public function handle(AutomationHistoryPruned $event): void
    {
        $home = RecordReference::fromText($event->place);

        if (! $home->isOf(Inbox::class)) {
            return;
        }

        $records = array_map(self::referenceOf(...), $event->runIds);

        $this->commands->dispatch(new RemoveRecordMarksCommand($home->id, $records));
    }

    /** The record reference a run's mark stores. */
    private static function referenceOf(string $runId): string
    {
        return RecordReference::to(AutomationRun::class, $runId)->toText();
    }
}
