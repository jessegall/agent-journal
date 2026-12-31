<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Options\Option;
use Domain\Core\Agents\Models\Agent;
use Domain\Core\Agents\Models\AgentAssignment;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Domain\Core\Inboxes\Enums\ArchiveFilter;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\InboxMemberFilters;
use Illuminate\Container\Attributes\Scoped;

/**
 * Where an agent works for its owner: the active inbox it shares with the actor it belongs to.
 */
#[Scoped]
final readonly class OwnerInboxReader
{
    public function __construct(
        private InboxesApi $inboxes,
        private ActorResolver $actors,
        private ActorNameReader $names,
    ) {}

    /**
     * The active inbox the agent shares with its owner; none for an agent without an owner or such an inbox.
     *
     * @param  string  $agentActorId
     * @return Option<string>
     */
    public function inboxOf(string $agentActorId): Option
    {
        return $this->inboxSharedBy($this->actors->actorOf($agentActorId));
    }

    /**
     * The active inbox the actor shares with its owner; none for an actor without an owner or such an inbox.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    private function inboxSharedBy(Actor $agent): Option
    {
        $ownerId = $agent instanceof Agent ? $agent->owner_actor_id : Agent::ownerIdOf($agent->actorId());

        return $ownerId
            ->map($this->actors->actorOf(...))
            ->map(static fn (Actor $owner): InboxFilters => InboxFilters::forActor($agent)->alsoWith($owner))
            ->map(static fn (InboxFilters $filters): InboxFilters => $filters->matching(ArchiveFilter::Active))
            ->flatMap($this->inboxes->findFirst(...))
            ->map(static fn (InboxContract $inbox): string => $inbox->id);
    }

    /**
     * Whether the agent's owner is a member of the inbox.
     */
    public function isOwnerIn(string $inboxId, string $agentActorId): bool
    {
        $chat = InboxFilters::all()->only($inboxId);

        return Agent::ownerIdOf($agentActorId)
            ->filter(fn (string $ownerId): bool => $this->inboxes->exists($chat->withAnyOf([$ownerId])))
            ->isDefined();
    }

    /**
     * The name of the owner of each of the inboxes, by its id; one without an owner is left out.
     *
     * @param  list<string>  $inboxIds
     * @return array<string, string>
     */
    public function ownerNamesOf(array $inboxIds): array
    {
        if ($inboxIds === []) {
            return [];
        }

        $ownerIds = [];

        foreach ($this->inboxes->findManyById($inboxIds) as $inbox) {
            foreach ($inbox->ownerActorId as $ownerId) {
                $ownerIds[$inbox->id] = $ownerId;
            }
        }

        $names = $this->names->namesOf(array_values($ownerIds));

        return array_map(
            static fn (string $ownerId): string => $names[$ownerId],
            array_filter($ownerIds, static fn (string $ownerId): bool => isset($names[$ownerId])),
        );
    }

    /**
     * The inbox where work waits for the agent: the one it shares with its owner, or else that of its newest
     * assignment.
     *
     * @param  Actor  $agent
     * @return Option<string>
     */
    public function inboxAwaiting(Actor $agent): Option
    {
        $inbox = $this->inboxSharedBy($agent);

        if ($inbox->isDefined()) {
            return $inbox;
        }

        return AgentAssignment::query()
            ->forChildActor($agent->actorId())
            ->latest('id')
            ->option()
            ->map(static fn (AgentAssignment $work): string => $work->inbox_id);
    }

    /**
     * The inbox where work waits for each of the agents, by actor id.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    public function inboxesAwaiting(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $companions = [];

        foreach (Agent::query()->forActorIds($actorIds)->get() as $agent) {
            foreach ($agent->owner_actor_id as $ownerId) {
                $companions[$agent->actor_id] = $ownerId;
            }
        }

        $inboxes = [];

        if ($companions !== []) {
            $filters = InboxMemberFilters::newestShared($companions);

            foreach ($this->inboxes->findMembers($filters) as $member) {
                $inboxes[$member->actorId] = $member->inboxId;
            }
        }

        $remaining = array_values(array_diff($actorIds, array_keys($inboxes)));

        if ($remaining === []) {
            return $inboxes;
        }

        $assignments = AgentAssignment::query()->whereIn('child_actor_id', $remaining)
            ->distinct('child_actor_id')->orderBy('child_actor_id')->orderByDesc('id')->get();

        foreach ($assignments as $assignment) {
            $inboxes[$assignment->child_actor_id] = $assignment->inbox_id;
        }

        return $inboxes;
    }

    /**
     * Whether the message is an agent's answer to the reader, and requests no answer itself.
     */
    public function isAnswerOfAgent(MessageContract $message, Actor $reader): bool
    {
        if ($message->requestsAnswer) {
            return false;
        }

        $answersReader = $message->quotedMessage()
            ->filter(static fn (MessageContract $quoted): bool => $quoted->actorId === $reader->actorId())
            ->isDefined();

        return $answersReader && Agent::query()->forActorId($message->actorId)->exists();
    }
}
