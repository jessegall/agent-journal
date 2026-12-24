<?php

declare(strict_types=1);

namespace Domain\Automation\Listeners;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Automation\Events\AutomationDraftDeleted;
use Domain\Automation\Models\AutomationDraft;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;

/**
 * Closes the card of a draft that is gone or stands in another chat now.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class CloseCardOfDraft
{
    public function __construct(private ChatApi $chats) {}

    /**
     * Closes its card in every chat.
     */
    public function handle(AutomationDraftDeleted $event): void
    {
        $this->chats->undock(RecordReference::to(AutomationDraft::class, $event->draftId));
    }
}
