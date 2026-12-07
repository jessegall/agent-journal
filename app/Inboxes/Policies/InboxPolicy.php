<?php

declare(strict_types=1);

namespace App\Inboxes\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Agents\Enums\AccessType;
use App\Inboxes\Models\Inbox;
use Illuminate\Auth\Access\Response;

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

    public static function model(): string
    {
        return Inbox::class;
    }

    /**
     * Opening an inbox needs the caller among its members, or the journal; only the journal opens one it is in.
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

        if (array_any($members, $system->isSameAs(...))) {
            return Response::deny('Only the journal opens an inbox it is in.');
        }

        if (! array_any($members, $opener->isSameAs(...))) {
            return Response::deny('The opener is not among the members.');
        }

        return Response::allow();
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

    private function membership(Actor $caller, Inbox $inbox): Response
    {
        $reference = ActorReference::of($caller);

        if ($reference->isSameAs(ActorReference::system()) || $inbox->hasActiveMember($reference)) {
            return Response::allow();
        }

        return Response::deny('The actor is not in this inbox.');
    }
}
