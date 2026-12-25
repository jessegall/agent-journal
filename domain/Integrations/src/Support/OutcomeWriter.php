<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\CurrentActor;
use Domain\Core\Agents\Contracts\RecordReplySender;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * Writes what a user decided in the chat of the agent that waits for it, so the agent goes on.
 */
final readonly class OutcomeWriter
{
    public function __construct(
        private RecordReplySender $replies,
        private InboxesApi $inboxes,
        private CurrentActor $current,
    ) {}

    /**
     * Writes the line of the notice as the user; nothing in a chat that is gone or that the user is not in.
     */
    public function write(string $inboxId, string $userId, RecordNotice $notice): void
    {
        if (! $this->inboxes->exists(InboxFilters::all()->only($inboxId)->withAnyOf([$userId]))) {
            return;
        }

        $this->current->actingAs($userId, fn () => $this->replies->send($inboxId, $notice, $notice->line));
    }
}
