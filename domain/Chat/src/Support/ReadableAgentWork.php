<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\AgentWorkReader;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Policies\ChatPolicy;
use Domain\Chat\Support\Dto\AgentTalkSources;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentReadAccess;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Override;

/**
 * Gives what an agent did and wrote to a viewer who may read it, and nothing to anyone else.
 */
#[Scoped]
final readonly class ReadableAgentWork implements AgentWorkReader
{
    public function __construct(
        private AgentReadAccess $access,
        private ActorResolver $actors,
        private AgentsApi $agents,
        private CurrentActor $current,
        private ChatPolicy $chats,
        private StartedAgentHistoryReader $work,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function activityOf(string $agentId): array
    {
        return $this->readable($agentId)
            ->map(fn (AgentContract $agent): array => $this->work->activityOf($agent->id))
            ->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function openedCallOf(string $agentId, string $key): array
    {
        return $this->readable($agentId)
            ->map(fn (AgentContract $agent): array => $this->work->openedCallOf($agent->id, $key))
            ->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function talkOf(string $agentId): array
    {
        return $this->sourcesOf($agentId)->map($this->talkWith(...))->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function activityEvents(string $agentId): array
    {
        return $this->readable($agentId)
            ->map(fn (AgentContract $agent): array => $this->work->activityEventsOf($this->work->workerOf($agent)))
            ->getOrElse([]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function talkEvents(string $agentId): array
    {
        return $this->sourcesOf($agentId)->map($this->talkEventsOf(...))->getOrElse([]);
    }

    /**
     * The agent when the viewer may read it; none otherwise, also for one that does not exist.
     *
     * @param  string  $agentId
     * @return Option<AgentContract>
     */
    private function readable(string $agentId): Option
    {
        if (! $this->access->mayRead($this->current->actor(), $agentId)) {
            return new None();
        }

        return $this->agents->findById($agentId);
    }

    /**
     * Where the talk of the agent stands for the viewer, read once in a request for all that asks; none when the viewer
     * may not read the agent.
     *
     * @param  string  $agentId
     * @return Option<AgentTalkSources>
     */
    private function sourcesOf(string $agentId): Option
    {
        $viewerId = $this->current->actor()->actorId();

        return once(fn (): Option => $this->readSourcesOf($viewerId, $agentId));
    }

    /**
     * Reads where the talk of the agent stands for the viewer.
     *
     * @param  string  $viewerId
     * @param  string  $agentId
     * @return Option<AgentTalkSources>
     */
    private function readSourcesOf(string $viewerId, string $agentId): Option
    {
        $viewer = $this->actors->actorOf($viewerId);

        return $this->readable($agentId)->map(function (AgentContract $agent) use ($viewer): AgentTalkSources {
            $parentInboxes = $this->work->inboxesWithParentOf($agent);
            $chats = $parentInboxes === [] ? $this->chatsOf($agent, $viewer) : [];

            return new AgentTalkSources($agent, $parentInboxes, $chats);
        });
    }

    /**
     * The talk in the inboxes the agent shares with its parent, or else in each chat it came from, the oldest first.
     *
     * @param  AgentTalkSources  $sources
     * @return list<TalkMessageData>
     */
    private function talkWith(AgentTalkSources $sources): array
    {
        if ($sources->parentInboxes !== []) {
            return $this->work->talkWithParentOf($sources->agent, $sources->parentInboxes);
        }

        return $this->work->talkIn($sources->agent, $sources->chats, $sources->parentInboxes);
    }

    /**
     * The broadcasts of the talk, placed at the inboxes shared with the parent or else at the chats the viewer may see.
     *
     * @param  AgentTalkSources  $sources
     * @return list<string>
     */
    private function talkEventsOf(AgentTalkSources $sources): array
    {
        if ($sources->parentInboxes !== []) {
            return $this->work->talkEventsWithParentOf($sources->agent, $sources->parentInboxes);
        }

        $places = array_map(
            static fn (InboxContract $chat): RecordReference => RecordReference::to(Inbox::class, $chat->id),
            $sources->chats,
        );

        return $this->work->talkEventsOf($sources->agent, $places);
    }

    /**
     * The chats the agent or an agent above it was started in, those the viewer may see.
     *
     * @param  AgentContract  $agent
     * @param  Actor  $viewer
     * @return list<InboxContract>
     */
    private function chatsOf(AgentContract $agent, Actor $viewer): array
    {
        $family = [$agent, ...$this->agents->findMany(AgentFilters::above($agent->actorId))];
        $inboxIds = [];

        foreach ($family as $member) {
            foreach ($member->originSubject->flatMap(InboxSubject::inboxIdOf(...)) as $inboxId) {
                $inboxIds[] = $inboxId;
            }
        }

        $uniqueIds = array_values(array_unique($inboxIds));

        return $this->chats->visibleInboxes($viewer, $uniqueIds)->values()->all();
    }
}
