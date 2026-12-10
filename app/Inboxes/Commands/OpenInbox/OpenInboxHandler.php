<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorSource;
use App\Actors\Exceptions\ActorUnavailable;
use App\Bus\Attributes\Atomic;
use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Commands\CreateInbox\CreateInboxCommand;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Exceptions\InvalidInboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Actors\ActorNameResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Time\Contracts\ServerClock;
use Generator;
use PhpOption\Option;

#[Atomic]
/**
 * Checks the members, then finds the members' inbox: the one holding their address, else the oldest
 * with exactly these members, else a new one under the title or the members' names.
 */
final readonly class OpenInboxHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  InboxResolver<Option<Inbox>>  $addressed
     * @param  InboxResolver<Option<Inbox>>  $inbox
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Lock, Scoped(InboxResolver::ADDRESSED_TO, 'memberGroup')]
        private InboxResolver $addressed,

        #[Optional, Lock, Scoped(InboxResolver::WITH_EXACTLY, 'memberGroup', InboxResolver::OLDEST_FIRST)]
        private InboxResolver $inbox,

        // ----------[ Dependencies ]----------

        private ActorSource $actors,
        private ServerClock $clock,

    ) {}

    /**
     * @return Generator<int, CreateInboxCommand, mixed, Inbox>
     */
    public function handle(OpenInboxCommand $command): Generator
    {
        $members = $command->memberGroup();

        $this->assertMembersValid($members);

        $key = $members->key();
        $existing = $this->existingInbox($key);

        if ($existing->isDefined()) {
            return $existing->get();
        }

        $label = $command->title ?? $this->labelOf($members);

        $created = yield from $this->childResult(new CreateInboxCommand($label));

        $inbox = InboxResolver::one($created->id)->locked()->resolve();

        foreach ($members->actors as $actor) {
            $inbox->createInboxMember($actor, $this->clock->now());
        }

        $inbox->createInboxMemberSet($key);

        return $inbox;
    }

    /**
     * Refuses a member the journal does not know; the journal is a member as it is.
     *
     * @throws InvalidInboxMemberGroup
     */
    private function assertMembersValid(InboxMemberGroup $members): void
    {
        $system = ActorReference::system();

        foreach ($members->actors as $member) {
            if ($member->isSameAs($system)) {
                continue;
            }

            $this->assertKnown($member);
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
     * The inbox that holds the members' address, else the oldest with exactly these members, which takes the address.
     *
     * @return Option<Inbox>
     */
    private function existingInbox(string $key): Option
    {
        $found = $this->addressed->resolve();

        if ($found->isDefined()) {
            return $found;
        }

        $oldest = $this->inbox->resolve();
        $oldest->forAll(static fn (Inbox $inbox) => $inbox->createInboxMemberSet($key));

        return $oldest;
    }

    /**
     * The members' names in order; a member whose name cannot be read is named by its reference.
     */
    private function labelOf(InboxMemberGroup $members): string
    {
        $names = ActorNameResolver::of($members->actors)->resolve();
        $labels = [];

        foreach ($members->actors as $actor) {
            $labels[] = $names->nameOf($actor) ?? $actor->text();
        }

        return implode(', ', $labels);
    }
}
