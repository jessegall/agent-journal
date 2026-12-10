<?php

declare(strict_types=1);

namespace App\Messages\Policies;

use App\Access\Contracts\Policy;
use App\Actors\ActorReference;
use App\Actors\Contracts\Actor;
use App\Actors\Enums\ActorAbility;
use App\Agents\Enums\AccessType;
use App\Agents\Models\Agent;
use App\Inboxes\Models\Inbox;
use App\Messages\Models\Message;
use App\Resolvers\Agents\AgentResolver;
use App\Resolvers\Inboxes\InboxResolver;
use Illuminate\Auth\Access\Response;

/**
 * Who may write a message into an inbox: sending, retrying a delivery or reacting is creating a message there.
 */
final readonly class MessagePolicy implements Policy
{
    public const array ACCESSES = [
        AccessType::Create,
    ];

    public static function model(): string
    {
        return Message::class;
    }

    /**
     * Writing in an inbox needs the caller in it, or the journal; an agent writes only to the default inbox of an
     * agent of its own project.
     */
    public function create(Actor $caller, string $inboxId): Response
    {
        $inbox = InboxResolver::one($inboxId)->resolve();
        $writer = ActorReference::of($caller);
        $isMemberOrJournal = $writer->isSameAs(ActorReference::system()) || $inbox->hasActiveMember($writer);

        if (! $isMemberOrJournal) {
            return Response::deny('The actor is not in this inbox.');
        }

        return self::projectEdge($writer, $inbox);
    }

    /**
     * An agent writes only to the default inbox of an agent of its own project; a user or a shared inbox is not
     * checked.
     */
    private static function projectEdge(ActorReference $writer, Inbox $inbox): Response
    {
        if (! ActorAbility::WorksInSessions->isHeldBy($writer)) {
            return Response::allow();
        }

        $agent = AgentResolver::one($writer->id)->resolve();

        foreach (self::holdersOf($inbox) as $holder) {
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
}
