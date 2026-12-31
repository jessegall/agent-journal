<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Contracts\AgentWorkReader;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Policies\ChatPolicy;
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
        return $this->readable($agentId)->map($this->talkWith(...))->getOrElse([]);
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
        return $this->readable($agentId)->map($this->talkEventsOf(...))->getOrElse([]);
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
     * The talk in the inbox the agent shares with its parent, or else in each chat it came from, the oldest first.
     *
     * @param  AgentContract  $agent
     * @return list<TalkMessageData>
     */
    private function talkWith(AgentContract $agent): array
    {
        if ($this->work->inboxesWithParentOf($agent) !== []) {
            return $this->work->talkWithParentOf($agent);
        }

        $talk = [];

        foreach ($this->chatsOf($agent) as $chat) {
            array_push($talk, ...$this->work->talkIn($chat, $agent->id));
        }

        // Each chat gives the same narration, which then stands here once.
        $talk = array_column($talk, null, 'id');

        usort($talk, static fn (TalkMessageData $one, TalkMessageData $other): int => $one->at <=> $other->at);

        return $talk;
    }

    /**
     * The broadcasts of the talk, placed at the inbox shared with the parent or else at the chats the viewer may see.
     *
     * @param  AgentContract  $agent
     * @return list<string>
     */
    private function talkEventsOf(AgentContract $agent): array
    {
        if ($this->work->inboxesWithParentOf($agent) !== []) {
            return $this->work->talkEventsWithParentOf($agent);
        }

        $places = array_map(
            static fn (InboxContract $chat): RecordReference => RecordReference::to(Inbox::class, $chat->id),
            $this->chatsOf($agent),
        );

        return $this->work->talkEventsOf($agent, $places);
    }

    /**
     * The chats the agent or an agent above it was started in, those the viewer may see.
     *
     * @param  AgentContract  $agent
     * @return list<InboxContract>
     */
    private function chatsOf(AgentContract $agent): array
    {
        $family = [$agent, ...$this->agents->findMany(AgentFilters::above($agent->actorId))];
        $inboxIds = [];

        foreach ($family as $member) {
            foreach ($member->originSubject->flatMap(InboxSubject::inboxIdOf(...)) as $inboxId) {
                $inboxIds[] = $inboxId;
            }
        }

        $chats = [];

        foreach (array_unique($inboxIds) as $inboxId) {
            foreach ($this->chats->visibleInbox($inboxId) as $chat) {
                $chats[] = $chat;
            }
        }

        return $chats;
    }
}
