<?php

declare(strict_types=1);

namespace App\Inboxes;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Inboxes\Contracts\InboxRepository;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Inboxes\Models\InboxMember;
use App\Inboxes\Models\InboxMemberSet;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Time\Contracts\ServerClock;

/**
 * Opens the inbox an exact set of members reaches together: it finds the one at their address or makes it.
 */
final readonly class InboxMembershipService
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ActorBatchLabelProvider $labels,
        private InboxRepository $inboxes,
        private ServerClock $clock,

    ) {}

    /**
     * The inbox these members reach together: the one holding their address, else the oldest inbox with exactly these
     * members, else a new one under the title or the members' names. A title never makes a new inbox nor renames one.
     */
    public function open(InboxMemberGroup $members, string|null $title): Inbox
    {
        $key = $members->key();
        $found = InboxMemberSetResolver::locking()->option($key)->resolve();

        if ($found->isDefined()) {
            $address = $found->get();

            return $this->inbox->one($address->inbox_id)->resolve();
        }

        $existing = $this->inboxes->oldestWithExactly($members);

        if ($existing !== null) {
            InboxMemberSet::create($key, $existing);

            return $existing;
        }

        return $this->createInbox($members, $title, $key);
    }

    private function labelOf(InboxMemberGroup $members): string
    {
        $names = $this->labels->labelsFor($members->actors);

        $labels = array_map(
            static fn (ActorReference $actor): string => $names->nameOf($actor) ?? $actor->text(),
            $members->actors,
        );

        return implode(', ', $labels);
    }

    private function createInbox(InboxMemberGroup $members, string|null $title, string $key): Inbox
    {
        $inbox = Inbox::create($title ?? $this->labelOf($members));

        foreach ($members->actors as $actor) {
            InboxMember::create($inbox->id, $actor, $this->clock->now());
        }

        InboxMemberSet::create($key, $inbox);

        return $inbox;
    }
}
