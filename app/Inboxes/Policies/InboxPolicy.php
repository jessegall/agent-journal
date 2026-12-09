<?php

declare(strict_types=1);

namespace App\Inboxes\Policies;

use App\Access\Contracts\Policy;
use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Enums\ActorAbility;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use App\Resolvers\Agents\AgentResolver;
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
     * Opening an inbox needs the caller among its members, or the journal, or the inbox to be one actor's own, as
     * starting an agent gives it; only the journal opens one it is in, and a user among the members must be admitted
     * to inboxes. An opener outside the inbox can neither read it nor change who is in it.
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

        return $this->membersRule($opener, $system, $members);
    }

    /**
     * The journal stays out of an inbox others open, the opener is among the members, and each member can use inboxes.
     *
     * @param  list<ActorReference>  $members
     */
    private function membersRule(ActorReference $opener, ActorReference $system, array $members): Response
    {
        if (self::hasMember($members, $system)) {
            return Response::deny('Only the journal opens an inbox it is in.');
        }

        $isSoleMemberInbox = count($members) === 1;

        $isOutsider = ! $isSoleMemberInbox && ! self::hasMember($members, $opener);

        if ($isOutsider) {
            return Response::deny('The opener is not among the members.');
        }

        if (! $this->canAllUseInboxes($members)) {
            return Response::deny('A member is not admitted to inboxes.');
        }

        return Response::allow();
    }

    /**
     * Whether the member can use inboxes: every actor but a user the Gate keeps from them, such as a disabled one.
     */
    private function canUseInboxes(ActorReference $member): bool
    {
        $usesInboxInBrowser = ActorAbility::UsesInboxInBrowser->isHeldBy($member);

        return ! $usesInboxInBrowser || $this->gate->forUser($member)->allows('useInboxes', User::class);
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
        $membership = $this->membership($caller, $inbox);

        if ($membership->denied()) {
            return $membership;
        }

        return self::projectEdge($caller, $inbox);
    }

    /**
     * An agent writes only to the default inbox of an agent of its own project; a user or a shared inbox is not
     * checked.
     */
    private static function projectEdge(Actor $caller, Inbox $inbox): Response
    {
        $sender = ActorReference::of($caller);

        if (! ActorAbility::WorksInSessions->isHeldBy($sender)) {
            return Response::allow();
        }

        $agent = AgentResolver::one($sender->id)->resolve();
        $holders = self::holdersOf($inbox);

        foreach ($holders as $holder) {
            if (! $holder->projectOwner()->canJoin($agent->projectOwner())) {
                return Response::deny('An agent writes only to the inbox of an agent of its own project.');
            }
        }

        return Response::allow();
    }

    /**
     * The agents among the inbox's members whose default inbox it is.
     *
     * @return list<Agent>
     */
    private static function holdersOf(Inbox $inbox): array
    {
        $members = $inbox->activeActorsOfType(Agent::class);
        $agentIds = array_map(static fn (ActorReference $member): string => $member->id, $members);
        $agents = AgentResolver::collection($agentIds)->resolve();
        $holders = $agents->filter(static fn (Agent $agent): bool => $agent->default_inbox_id === $inbox->id);

        return $holders->values()->all();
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

    /**
     * @param  list<ActorReference>  $members
     */
    private function canAllUseInboxes(array $members): bool
    {
        return array_all($members, $this->canUseInboxes(...));
    }

    private static function isMemberOrJournal(ActorReference $actor, Inbox $inbox): bool
    {
        return $actor->isSameAs(ActorReference::system()) || $inbox->hasActiveMember($actor);
    }
}
