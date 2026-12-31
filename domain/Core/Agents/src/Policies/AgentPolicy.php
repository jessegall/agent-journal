<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Policies;

use App\Engine\Actors\ActorUserReader;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\UserActorType;
use App\Engine\Options\Some;
use App\Engine\Records\RecordOwnerAccess;
use Domain\Core\Agents\Contracts\AgentChangeAccess;
use Domain\Core\Agents\Contracts\AgentReadAccess;
use Domain\Core\Agents\Contracts\AgentUserChat;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Enums\InboxAccess;
use Domain\Core\Inboxes\InboxFilters;
use Override;

/**
 * Who may read an agent: its owner, an agent working for that owner, or an owner of the journal. Of those agents only
 * itself and the ones above it change it. A user who takes part in its chat may also dismiss it.
 */
final readonly class AgentPolicy implements AgentChangeAccess, AgentReadAccess
{
    public function __construct(
        private ActorUserReader $users,
        private InboxesApi $inboxes,
        private AgentUserChat $userChat,
        private RecordOwnerAccess $line,
        private UserActorType $userType,
    ) {}

    /**
     * Whether the actor may read what the agent keeps for itself, such as the values of its scripts.
     */
    public function view(Actor $actor, Agent $agent): bool
    {
        return $this->users->manages($actor, $agent->owner_actor_id->getOrElse($agent->actor_id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayRead(Actor $viewer, string $agentId): bool
    {
        foreach (Agent::findById($agentId) as $agent) {
            return $this->view($viewer, $agent);
        }

        return false;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function readableIds(Actor $viewer, array $agentIds): array
    {
        $reader = $this->users->withUser($viewer);

        return Agent::query()
            ->whereKey($agentIds)
            ->get()
            ->filter($this->view($reader, ?))
            ->map(static fn (Agent $agent): string => $agent->id)
            ->values()
            ->all();
    }

    /**
     * Whether the actor may change the agent's profile, model and instructions; an agent only its own and those of the
     * agents below it.
     */
    public function update(Actor $actor, Agent $agent): bool
    {
        return $this->view($actor, $agent) && $this->line->decidesAbout($actor, new Some($agent->actor_id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function mayChange(Actor $actor, string $agentId): bool
    {
        foreach (Agent::findById($agentId) as $agent) {
            return $this->update($actor, $agent);
        }

        return false;
    }

    /**
     * Whether the actor may delete the agent.
     */
    public function delete(Actor $actor, Agent $agent): bool
    {
        return $this->update($actor, $agent);
    }

    /**
     * Whether the actor may dismiss the agent, stop it and change what is its own: it may change the agent, or is a
     * user in the chat of an agent that works for someone.
     */
    public function dismiss(Actor $actor, Agent $agent): bool
    {
        if ($this->update($actor, $agent)) {
            return true;
        }

        return $this->userType->includes($actor)
            && $agent->owner_actor_id->isDefined()
            && $this->userChat->of($agent)->map($this->takesPart($actor, ?))->getOrElse(false);
    }

    /**
     * Whether the actor takes part in the chat, or may change every agent of a conversation of agents alone.
     */
    public function takesPart(Actor $actor, string $inboxId): bool
    {
        $filters = InboxFilters::all()->withMembers()->only($inboxId);
        $chat = $this->inboxes->findMany($filters)->get($inboxId);

        if ($chat === null) {
            return false;
        }

        if ($chat->memberAccessOf($actor->actorId())->select(InboxAccess::Full)->isDefined()) {
            return true;
        }

        $memberIds = $chat->memberActorIds();
        $agents = Agent::query()->forActorIds($memberIds)->get();

        return $agents->count() === count($memberIds) && $agents->every($this->update($actor, ?));
    }
}
