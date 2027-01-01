<?php

declare(strict_types=1);

namespace Domain\Integrations\Support;

use App\Engine\Actors\CurrentActor;
use Domain\Core\Agents\Contracts\RecordReplySender;
use Domain\Core\Agents\Dto\RecordNotice;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Integrations\Events\OutcomeUnwritten;
use Illuminate\Contracts\Events\Dispatcher;

/**
 * Writes what a user decided in the chat of the agent that waits for it, so the agent goes on.
 */
final readonly class OutcomeWriter
{
    public function __construct(
        private RecordReplySender $replies,
        private InboxesApi $inboxes,
        private CurrentActor $current,
        private Dispatcher $events,
    ) {}

    /**
     * Whether the chat still stands and the user is in it, so that something can be written there as that user.
     */
    public function reaches(string $inboxId, string $userId): bool
    {
        return $this->inboxes->exists(InboxFilters::all()->only($inboxId)->withAnyOf([$userId]));
    }

    /**
     * Writes a line that belongs to no card as a message of the user; nothing in a chat that is gone or that the user is
     * not in.
     */
    public function say(string $inboxId, string $userId, string $line): void
    {
        if (! $this->reaches($inboxId, $userId)) {
            return;
        }

        $this->current->standingInFor($userId, fn () => $this->inboxes->send($inboxId, $line));
    }

    /**
     * Writes the line of the notice as the user, or hands it to its agent when the user cannot write there.
     */
    public function write(string $inboxId, string $userId, RecordNotice $notice): void
    {
        $this->writeTogether($inboxId, $userId, [$notice]);
    }

    /**
     * Writes the lines of the notices as one message of the user, or hands each to its agent when the chat is gone or the
     * user is not in it.
     *
     * @param  string  $inboxId
     * @param  string  $userId
     * @param  list<RecordNotice>  $notices
     */
    public function writeTogether(string $inboxId, string $userId, array $notices): void
    {
        if (! $this->reaches($inboxId, $userId)) {
            foreach ($notices as $notice) {
                $this->events->dispatch(new OutcomeUnwritten($notice->actorId(), $notice->source(), $notice->text(), $userId));
            }

            return;
        }

        $this->current->standingInFor($userId, fn () => $this->replies->sendTogether($inboxId, $notices));
    }
}
