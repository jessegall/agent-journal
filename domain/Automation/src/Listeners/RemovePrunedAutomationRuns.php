<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Events\AutomationHistoryPruned;
use Domain\Automation\Models\AutomationRun;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Models\Inbox;

/**
 * Removes the chat lines for runs that were pruned from an automation.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class RemovePrunedAutomationRuns
{
    public function __construct(private ChatApi $chats) {}

    /**
     * Removes the pruned runs' references from their home chat.
     */
    public function handle(AutomationHistoryPruned $event): void
    {
        $home = RecordReference::fromText($event->place);

        if (! $home->isOf(Inbox::class)) {
            return;
        }

        $records = array_map(RecordReference::to(AutomationRun::class, ?), $event->runIds);

        $this->chats->removeRecordMarks($home->id, $records);
    }
}
