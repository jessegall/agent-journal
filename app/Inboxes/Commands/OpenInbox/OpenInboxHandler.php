<?php

declare(strict_types=1);

namespace App\Inboxes\Commands\OpenInbox;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorSource;
use App\Actors\Contracts\RecipientActor;
use App\Actors\Exceptions\ActorUnavailable;
use App\Bus\Contracts\CommandHandler;
use App\Inboxes\Dtos\InboxMemberGroup;
use App\Inboxes\Exceptions\InvalidInboxMemberGroup;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Access\UserResolver;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Time\Contracts\ServerClock;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * Checks the members, then finds the members' inbox: the one holding their address, else the oldest
 * with exactly these members, else a new one under the title or the members' names.
 */
final readonly class OpenInboxHandler implements CommandHandler
{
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

    public function handle(OpenInboxCommand $command): Inbox
    {
        $members = $command->memberGroup();

        $this->assertMembersValid($members);

        $key = $members->key();
        $existing = $this->existingInbox($key);

        if ($existing->isDefined()) {
            return $existing->get();
        }

        return $this->createInbox($members, $command->title, $key);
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

    private function labelOf(InboxMemberGroup $members): string
    {
        $users = UserResolver::collection($members->userIds())->resolve();
        $agents = AgentResolver::collection($members->agentIds())->resolve();
        $named = $users->concat($agents)->keyBy(static fn (RecipientActor $actor) => $actor->actorId());

        $labels = array_map(
            static fn (ActorReference $actor): string => self::nameOf($named, $actor),
            $members->actors,
        );

        return implode(', ', $labels);
    }

    /**
     * The actor's display name, or its reference when no user or agent record names it.
     *
     * @param  Collection<string, RecipientActor>  $named
     */
    private static function nameOf(Collection $named, ActorReference $actor): string
    {
        $found = Option::fromValue($named->get($actor->id));
        $name = $found->map(static fn (RecipientActor $recipient) => $recipient->displayName());

        return $name->getOrElse($actor->text());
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
