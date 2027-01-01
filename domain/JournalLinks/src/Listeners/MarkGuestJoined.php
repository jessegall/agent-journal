<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Listeners;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\JournalLinks\Events\GuestJoined;
use Domain\JournalLinks\Models\GuestLink;

/**
 * Shows in the chat where a guest joined it.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class MarkGuestJoined
{
    public function __construct(private ChatApi $chat) {}

    /**
     * Marks the visit at this place of the chat.
     */
    public function handle(GuestJoined $event): void
    {
        foreach ($event->inboxId as $inboxId) {
            $this->chat->markRecord($inboxId, RecordReference::to(GuestLink::class, $event->linkId));
        }
    }
}
