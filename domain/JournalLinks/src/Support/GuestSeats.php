<?php

declare(strict_types=1);

namespace Domain\JournalLinks\Support;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxFilters;

/**
 * The place a guest takes among the members of a chat.
 */
final readonly class GuestSeats
{
    public function __construct(private InboxesApi $inboxes) {}

    /**
     * Takes the guest out of the chat, when one still stands there.
     *
     * @param  string  $inboxId
     * @param  Option<string>  $guestActorId
     */
    public function leave(string $inboxId, Option $guestActorId = new None()): void
    {
        foreach ($guestActorId as $actorId) {
            $filters = InboxFilters::forAnyOf([$actorId])->only($inboxId);

            foreach ($this->inboxes->findMany($filters) as $inbox) {
                $this->inboxes->removeMember($inbox->id, $actorId);
            }
        }
    }
}
