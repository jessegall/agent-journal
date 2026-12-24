<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\CurrentActor;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Writes what a user decided in the chat of the agent that waits for it, so the agent goes on.
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class OutcomeWriter
{
    public function __construct(
        private ChatApi $chat,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * Writes the text about the record as the user; nothing in a chat that is gone or that the user is not in.
     */
    public function write(string $inboxId, string $userId, RecordReference $record, string $text): void
    {
        if (! $this->inboxes->exists(InboxFilters::all()->only($inboxId)->withAnyOf([$userId]))) {
            return;
        }

        $this->current->actingAs($userId, fn () => $this->chat->writeReply($inboxId, $record, $text));
    }
}
