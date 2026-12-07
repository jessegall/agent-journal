<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorBatchLabelProvider;
use App\Actors\Contracts\ActorRepository;
use App\Actors\Enums\ActorAbility;
use App\Actors\Exceptions\ActorUnavailable;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Contracts\InboxEligibility;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Exceptions\InvalidInboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Inboxes\InboxMemberSetResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use App\Support\Time\Contracts\ServerClock;
use PhpOption\Option;

// ----------[ Scopes ]----------

#[Scoped(Inbox::class, [new PredicateScope('withExactly', new Bind('memberGroup')), new PredicateScope('oldestFirst')])]

/**
 * Checks the opener and the members, then finds the members' inbox: the one holding their address, else the oldest
 * with exactly these members, else a new one under the title or the members' names.
 */
final readonly class OpenInboxHandler implements CommandHandler
{
    /**
     * @param  InboxResolver<Option<Inbox>>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ActorRepository $actors,
        private InboxEligibility $eligibility,
        private ActorBatchLabelProvider $labels,
        private ServerClock $clock,

    ) {}

    public function handle(OpenInboxCommand $command): Inbox
    {
        $members = $command->memberGroup();
        $this->assertCanOpen($command->actor(), $members);
        $key = $members->key();
        $existing = $this->existingInbox($members, $key);

        if ($existing->isDefined()) {
            return $existing->get();
        }

        return $this->createInbox($members, $command->title, $key);
    }

    /**
     * Refuses an opener outside the members, and a member who is unknown or not admitted; the system opens any.
     *
     * @throws InvalidInboxMemberGroup
     */
    private function assertCanOpen(ActorReference $opener, InboxMemberGroup $members): void
    {
        $system = ActorReference::system();

        if ($opener->isSameAs($system)) {
            return;
        }

        foreach ($members->actors as $member) {
            if ($member->isSameAs($system)) {
                throw InvalidInboxMemberGroup::unknownMember($member->text());
            }

            $this->assertKnown($member);
            $this->assertAdmitted($member);
        }

        $openers = array_filter($members->actors, fn (ActorReference $member) => $member->isSameAs($opener));

        if ($openers === []) {
            throw InvalidInboxMemberGroup::openerNotAMember();
        }
    }

    /**
     * @throws InvalidInboxMemberGroup
     */
    private function assertKnown(ActorReference $member): void
    {
        try {
            $this->actors->get($member);
        } catch (ActorUnavailable $missing) {
            throw InvalidInboxMemberGroup::unknownMember($member->text(), $missing);
        }
    }

    /**
     * @throws InvalidInboxMemberGroup
     */
    private function assertAdmitted(ActorReference $member): void
    {
        if (ActorAbility::UsesInboxInBrowser->isHeldBy($member) && ! $this->eligibility->isAdmitted($member)) {
            throw InvalidInboxMemberGroup::unknownMember($member->text());
        }
    }

    /**
     * The inbox that holds the members' address, else the oldest with exactly these members, which takes the address.
     *
     * @return Option<Inbox>
     */
    private function existingInbox(InboxMemberGroup $members, string $key): Option
    {
        $found = InboxMemberSetResolver::locking()->option($key)->resolve();

        if ($found->isDefined()) {
            return Option::fromValue(InboxResolver::locking()->one($found->get()->inbox_id)->resolve());
        }

        $oldest = $this->inbox->resolve();
        $oldest->forAll(static fn (Inbox $inbox) => $inbox->createInboxMemberSet($key));

        return $oldest;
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
            $inbox->createInboxMember($actor, $this->clock->now());
        }

        $inbox->createInboxMemberSet($key);

        return $inbox;
    }
}
