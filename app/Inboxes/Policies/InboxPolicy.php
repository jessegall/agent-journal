<?php

declare(strict_types=1);

namespace App\Inboxes\Policies;

use App\Access\Contracts\Policy;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Enums\ActorAbility;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;
use Illuminate\Auth\Access\Response;
use Illuminate\Contracts\Auth\Access\Gate;

/**
 * Who may open an inbox, change who is in one and leave one: every inbox member may open one and leave one it is in,
 * and only an actor granted Edit changes its members. Changing or leaving an inbox needs the caller in it, or the
 * journal.
 */
final readonly class InboxPolicy implements Policy
{
    public const array MESSAGE_ACCESSES = [
        AccessType::ReadMessages,
        AccessType::SendMessages,
        AccessType::MarkMessagesRead,
    ];

    public const array MEMBER_ACCESSES = [
        AccessType::Create,
        AccessType::Delete,
        ...self::MESSAGE_ACCESSES,
    ];

    public const array ACCESSES = [
        AccessType::Create,
        AccessType::Edit,
        AccessType::Delete,
        ...self::MESSAGE_ACCESSES,
        AccessType::PinMessages,
        AccessType::ChangeDock,
        AccessType::ReadAllMessages,
        AccessType::AdministerMessages,
    ];

    public function __construct(private Gate $gate) {}

    public static function model(): string
    {
        return Inbox::class;
    }

    /**
     * Opening an inbox needs the caller among its members, or the journal; only the journal opens one it is in, and
     * a user among the members must be admitted to inboxes.
     *
     * @param  list<ActorReference>  $members
     */
    public function create(Actor $caller, array $members): Response
    {
        $opener = ActorReference::of($caller);
        $system = ActorReference::system();

        if ($opener->isSameAs($system)) {
            return Response::allow();
        }

        if (self::hasMember($members, $system)) {
            return Response::deny('Only the journal opens an inbox it is in.');
        }

        if (! self::hasMember($members, $opener)) {
            return Response::deny('The opener is not among the members.');
        }

        if ($this->hasBarredMember($members)) {
            return Response::deny('A member is not admitted to inboxes.');
        }

        return Response::allow();
    }

    /**
     * Whether the member is a user who may not use inboxes, such as a disabled one.
     */
    private function isBarredFromInboxes(ActorReference $member): bool
    {
        $usesInboxes = ActorAbility::UsesInboxInBrowser->isHeldBy($member);

        return $usesInboxes && $this->gate->forUser($member)->denies('useInboxes', User::class);
    }

    /**
     * Changing who is in an inbox needs the caller in it, or the journal.
     */
    public function edit(Actor $caller, Inbox $inbox): Response
    {
        return $this->membership($caller, $inbox);
    }

    /**
     * Leaving an inbox needs the caller in it, or the journal.
     */
    public function delete(Actor $caller, Inbox $inbox): Response
    {
        return $this->membership($caller, $inbox);
    }

    /**
     * Writing in an inbox, such as sending a message or asking a question, needs the caller in it, or the journal.
     */
    public function sendMessages(Actor $caller, Inbox $inbox): Response
    {
        return $this->membership($caller, $inbox);
    }

    private function membership(Actor $caller, Inbox $inbox): Response
    {
        $reference = ActorReference::of($caller);

        if (self::isMemberOrJournal($reference, $inbox)) {
            return Response::allow();
        }

        return Response::deny('The actor is not in this inbox.');
    }

    /** @param list<ActorReference> $members */
    private static function hasMember(array $members, ActorReference $actor): bool
    {
        return array_any($members, $actor->isSameAs(...));
    }

    /** @param list<ActorReference> $members */
    private function hasBarredMember(array $members): bool
    {
        return array_any($members, $this->isBarredFromInboxes(...));
    }

    private static function isMemberOrJournal(ActorReference $actor, Inbox $inbox): bool
    {
        return $actor->isSameAs(ActorReference::system()) || $inbox->hasActiveMember($actor);
    }
}
