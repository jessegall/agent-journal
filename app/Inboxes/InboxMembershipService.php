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
use App\Resolvers\Inboxes\InboxMemberResolver;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\Time\Contracts\ServerClock;
use Closure;

/**
 * Keeps each exact member set's address on one inbox: opening by members finds or makes it, and a membership change
 * moves it in the same transaction.
 */
final readonly class InboxMembershipService
{
    /**
     * @param  InboxResolver<Inbox>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private InboxMemberSetResolver $set,

        #[Locked]
        private InboxResolver $inbox,

        #[Resolver]
        private InboxMemberResolver $member,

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

    /**
     * Runs a join or a leave on the locked inbox and moves its address to its new member set, unless another inbox
     * already holds that set; an inbox left empty holds no address, and no message moves.
     *
     * @param  Closure(): void  $change
     */
    public function changeMembers(string $inboxId, Closure $change): void
    {
        $inbox = $this->inbox->one($inboxId)->resolve();
        $address = $this->set->forInbox($inbox->id)->optional()->resolve();
        $address->forAll(static fn (InboxMemberSet $set) => $set->detach());

        $change();

        $actors = $this->member->activeActorsFor($inbox->id)->resolve();

        if ($actors === []) {
            return;
        }

        $key = InboxMemberGroup::of($actors)->key();

        if (! $this->set->isHeld($key)->resolve()) {
            InboxMemberSet::create($key, $inbox);
        }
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
