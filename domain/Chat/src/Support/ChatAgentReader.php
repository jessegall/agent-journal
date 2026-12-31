<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\UserReader;
use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Ids;
use App\Engine\Domains\PageMemory;
use App\Engine\Options\Option;
use Domain\Chat\Contracts\ChatAgents;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Core\Agents\ActorIdsByAgent;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\AwayActorIds;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Contracts\InboxMemberContract;
use Domain\Core\Inboxes\InboxMemberFilters;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Collection;
use Override;

/**
 * Reads the agents of a chat and where their work belongs.
 */
#[Scoped]
final readonly class ChatAgentReader implements ChatAgents
{
    public function __construct(
        private AgentsApi $agents,
        private AwayActorIds $away,
        private KnownAgents $knownAgents,
        private InboxesApi $inboxes,
        private Container $container,
        private PageMemory $page,
        private UserReader $users,
    ) {}

    /**
     * The chat's agent, the newest when it has several; none for a chat without one.
     *
     * @param  InboxContract  $inbox
     * @return Option<AgentContract>
     */
    public function agentOf(InboxContract $inbox): Option
    {
        return Option::fromValue($this->membersOf($inbox)->first());
    }

    /**
     * The member agents, by actor id, newest first.
     *
     * @param  InboxContract  $inbox
     * @return Collection<string, AgentContract>
     */
    private function membersOf(InboxContract $inbox): Collection
    {
        return $this->knownAgents->among($inbox->memberActorIds());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function membersIn(string $inboxId): Collection
    {
        return $this->page->remember(
            self::class.'.members.'.$inboxId,
            fn (): Collection => $this->policy()->visibleInbox($inboxId)
                ->map($this->membersOf(...))
                ->getOrElse(new Collection()),
        );
    }

    /**
     * Who may see a chat, made only for a question that needs it, as each hook of an agent makes this reader.
     */
    private function policy(): ChatPolicy
    {
        return $this->container->make(ChatPolicy::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function idsStartedIn(string $inboxId, Ids|ActorIds $format): array
    {
        $actorIdsByAgent = $this->startedIn($inboxId);

        if ($format instanceof Ids) {
            return array_keys($actorIdsByAgent);
        }

        return array_values(array_unique($actorIdsByAgent));
    }

    /**
     * The actor id of each agent started in the chat by the agent's id, read once for all that ask in a page or a job.
     *
     * @param  string  $inboxId
     * @return array<string, string>
     */
    private function startedIn(string $inboxId): array
    {
        $filters = AgentFilters::startedInInbox($inboxId);

        return $this->page->remember(
            self::class.'.started.'.$inboxId,
            fn (): array => $this->agents->findMany($filters, new ActorIdsByAgent()),
        );
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function homeMainActorIds(string $inboxId): array
    {
        return $this->page->remember(self::class.'.home.'.$inboxId, fn (): array => $this->readHomeActors($inboxId));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function homeInboxIdsOf(array $actorIds): array
    {
        if ($actorIds === []) {
            return [];
        }

        $agentIds = array_values(array_diff($actorIds, $this->users->ids()));

        if ($agentIds === []) {
            return [];
        }

        $family = $this->agents->findMany(AgentFilters::withAncestors($agentIds));
        $byActor = $family->keyBy('actorId');
        $roots = [];

        foreach ($byActor->only($agentIds) as $actorId => $agent) {
            $roots[$actorId] = self::rootOf($agent, $family)->actorId;
        }

        $homes = $this->oldestInboxesOf(array_values(array_unique($roots)));

        return array_map(static fn (string $root): Option => Option::fromArraysValue($homes, $root), $roots);
    }

    /**
     * The main agents for whom this is the oldest chat with a user.
     *
     * @param  string  $inboxId
     * @return list<string>
     */
    private function readHomeActors(string $inboxId): array
    {
        $userIds = $this->users->ids();
        $filters = InboxMemberFilters::oldestWithUsersForMembersOf($inboxId, $userIds);
        $homes = $this->inboxes->findMembers($filters);

        $roots = $homes->where('inboxId', $inboxId)
            ->map(static fn (InboxMemberContract $member): string => $member->actorId)
            ->values()
            ->all();

        if ($roots === []) {
            return [];
        }

        $mainFilters = AgentFilters::forActors($roots)->withoutParent();

        return $this->agents->findMany($mainFilters, new ActorIds());
    }

    /**
     * The oldest chat with a user, by its member actor id.
     *
     * @param  list<string>  $actorIds
     * @return array<string, string>
     */
    private function oldestInboxesOf(array $actorIds): array
    {
        return $this->page->rememberEach(self::class.'.oldest', $actorIds, function (array $unreadIds): array {
            $filters = InboxMemberFilters::oldestWithUsers($unreadIds);

            return $this->inboxes->findMembers($filters)->pluck('inboxId', 'actorId')->all();
        });
    }

    /**
     * The main agent above this agent, or the agent itself if nothing stands above it.
     *
     * @param  AgentContract  $agent
     * @param  Collection<string, covariant AgentContract>  $family
     * @return AgentContract
     */
    private static function rootOf(AgentContract $agent, Collection $family): AgentContract
    {
        foreach ($agent->parentId as $parentId) {
            if ($family->has($parentId)) {
                return self::rootOf($family->get($parentId), $family);
            }
        }

        return $agent;
    }

    /**
     * Whether the chat has an agent and it is away.
     */
    public function isAgentAway(InboxContract $inbox): bool
    {
        return $this->agentOf($inbox)
            ->filter($this->isAway(...))
            ->isDefined();
    }

    /**
     * Whether the agent has a place of its own and is not there.
     */
    private function isAway(AgentContract $agent): bool
    {
        return $this->agents->findMany(AgentFilters::all()->only($agent->id), $this->away) !== [];
    }
}
