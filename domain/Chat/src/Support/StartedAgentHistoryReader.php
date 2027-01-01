<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

use App\Engine\Actors\Contracts\ActorResolver;
use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Ids;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Events\DriverRunEvent;
use App\Http\Attributes\DataResolver;
use Domain\Chat\Data\StartedAgentActivityData;
use Domain\Chat\Data\StartedAgentCallData;
use Domain\Chat\Data\TalkEntryData;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentContract;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Contracts\WorkMessageContents;
use Domain\Core\Agents\Contracts\WorkToolCalls;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Inboxes\Contracts\AddressedLineEvent;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\Events\MessageReactionEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Reads what a child agent did and wrote, for whoever was already allowed to see it.
 */
#[Scoped]
final readonly class StartedAgentHistoryReader
{
    /**
     * The most inboxes of the child agent whose messages have the talk read again, the newest first.
     */
    private const int INBOX_LIMIT = 20;

    /**
     * How many of the newest messages with its parent the talk holds.
     */
    private const int MOST_MESSAGES = 200;

    public function __construct(
        private AgentsApi $agents,
        private WorkToolCalls $calls,
        private StartedAgentActivityReader $activities,
        private WorkMessageContents $contents,
        private CurrentActor $current,
        private ChatEntryReader $entries,
        private InboxesApi $inboxes,
        private ActorResolver $actors,
    ) {}

    /**
     * What the agent did, the newest first.
     *
     * @param  string  $agentId
     * @return list<StartedAgentActivityData>
     */
    public function activityOf(string $agentId): array
    {
        $filters = AgentFilters::all()->only($agentId);

        return $this->activities->linesOf($this->agents->findMany($filters, $this->calls)->sole());
    }

    /**
     * What the line with the key stands for.
     *
     * @param  string  $agentId
     * @param  string  $key
     * @return list<StartedAgentCallData>
     */
    public function openedCallOf(string $agentId, string $key): array
    {
        $filters = AgentFilters::all()->only($agentId);
        $calls = $this->agents->findMany($filters, $this->calls->ofRequest($key))->sole();
        $opened = Option::fromArraysValue($calls, 0);

        return $this->activities->openedCallsOf($opened);
    }

    /**
     * The actor whose runs hold the work of the child agent: its host when the driver started it itself.
     */
    public function workerOf(AgentContract $agent): RecordReference
    {
        $hostActorId = $agent->parentId
            ->filter(static fn (): bool => $agent->isNative)
            ->flatMap($this->agents->findById(...))
            ->map(static fn (AgentContract $host): string => $host->actorId);

        return RecordReference::toActor($hostActorId->getOrElse($agent->actorId));
    }

    /**
     * The broadcasts of the tools used in the runs of the worker.
     *
     * @param  RecordReference  $worker
     * @return list<string>
     */
    public function activityEventsOf(RecordReference $worker): array
    {
        return DataResolver::broadcastNamesAt([DriverRunEvent::class], [$worker]);
    }

    /**
     * The messages between the child agent and its parent that stand in the chats, as far as the viewer may read them,
     * with what the child wrote on the way in the inboxes of the two, the oldest first.
     *
     * @param  AgentContract  $agent
     * @param  list<InboxContract>  $chats
     * @param  list<InboxContract>  $parentInboxes
     * @return list<TalkMessageData>
     */
    public function talkIn(AgentContract $agent, array $chats, array $parentInboxes): array
    {
        $talk = [...$this->writtenIn($agent, $chats), ...$this->narrationOf($agent, $parentInboxes)];

        usort($talk, static fn (TalkMessageData $one, TalkMessageData $other): int => $one->at <=> $other->at);

        return $talk;
    }

    /**
     * The messages between the child agent and its parent that are marked in the chats.
     *
     * @param  AgentContract  $agent
     * @param  list<InboxContract>  $chats
     * @return list<TalkMessageData>
     */
    private function writtenIn(AgentContract $agent, array $chats): array
    {
        if ($chats === []) {
            return [];
        }

        $filters = WorkMessageFilters::withChild($agent->id)->last(self::MOST_MESSAGES);
        $ids = $this->agents->findWorkMessages($filters, $this->contents)->keys()->values()->all();

        if ($ids === []) {
            return [];
        }

        $viewer = $this->current->actor();
        $marks = ChatMark::query()->readableInAny($viewer, $chats)->workMessages($ids)->get()->groupBy('inbox_id');
        $entries = [];

        foreach ($chats as $chat) {
            foreach (Option::fromValue($marks->get($chat->id)) as $records) {
                $page = new ChatEntryPage($records, new None(), false);

                array_push($entries, ...$this->entries->listOf($chat, $page)->items);
            }
        }

        $written = new Collection($entries)->whereInstanceOf(TalkEntryData::class);

        return array_values(TalkMessageData::collect($written->all()));
    }

    /**
     * What the child agent wrote on the way in the inboxes it shares with its parent, which stands in no chat.
     *
     * @param  AgentContract  $agent
     * @param  list<InboxContract>  $inboxes
     * @return list<TalkMessageData>
     */
    private function narrationOf(AgentContract $agent, array $inboxes): array
    {
        $talk = [];

        foreach ($inboxes as $inbox) {
            foreach ($this->entries->newestNarrationIn($inbox, self::MOST_MESSAGES) as $message) {
                $isByAssignee = $message->actorId === $agent->actorId;

                $talk[] = TalkMessageData::ofMessage($message, ! $isByAssignee, $isByAssignee);
            }
        }

        return $talk;
    }

    /**
     * The inboxes the agent shares with the agent that started it alone; none for one that nobody started.
     *
     * @param  AgentContract  $agent
     * @return list<InboxContract>
     */
    public function inboxesWithParentOf(AgentContract $agent): array
    {
        foreach ($agent->parentId->flatMap($this->agents->findById(...)) as $parent) {
            $child = $this->actors->actorOf($agent->actorId);
            $other = $this->actors->actorOf($parent->actorId);
            $filters = InboxFilters::onlyBetween($child, $other)->withMembers()->limit(self::INBOX_LIMIT);

            return $this->inboxes->findMany($filters)->values()->all();
        }

        return [];
    }

    /**
     * The newest messages in the inboxes the agent shares with its parent, the oldest first.
     *
     * @param  AgentContract  $agent
     * @param  list<InboxContract>  $inboxes
     * @return list<TalkMessageData>
     */
    public function talkWithParentOf(AgentContract $agent, array $inboxes): array
    {
        $talk = [];

        foreach ($inboxes as $inbox) {
            foreach ($this->entries->newestMessagesIn($inbox, self::MOST_MESSAGES) as $message) {
                $isByAssignee = $message->actorId === $agent->actorId;

                $talk[] = TalkMessageData::ofMessage($message, ! $isByAssignee, $isByAssignee);
            }
        }

        usort($talk, static fn (TalkMessageData $one, TalkMessageData $other): int => $one->at <=> $other->at);

        return $talk;
    }

    /**
     * The broadcasts after which the talk with the parent is read again: the agent changes, or a message in an inbox
     * the two share does.
     *
     * @param  AgentContract  $agent
     * @param  list<InboxContract>  $inboxes
     * @return list<string>
     */
    public function talkEventsWithParentOf(AgentContract $agent, array $inboxes): array
    {
        $places = array_map(
            static fn (InboxContract $inbox): RecordReference => RecordReference::to(Inbox::class, $inbox->id),
            $inboxes,
        );

        return [
            DataResolver::broadcastNameAt(AgentEvent::class, RecordReference::toActor($agent->actorId)),
            ...DataResolver::broadcastNamesAt([MessageEvent::class, MessageReactionEvent::class], $places),
        ];
    }

    /**
     * The broadcasts after which the talk is read again: one is added to a chat, the child agent changes, or a message
     * in one of its inboxes does.
     *
     * @param  AgentContract  $agent
     * @param  list<RecordReference>  $chats
     * @return list<string>
     */
    public function talkEventsOf(AgentContract $agent, array $chats): array
    {
        return $this->talkSignalsOf($agent, $chats, MessageEvent::class);
    }

    /**
     * The broadcasts after which an open talk tab reads again: as those of the talk, but not for new narration, whose
     * line comes by itself.
     *
     * @param  AgentContract  $agent
     * @param  list<RecordReference>  $chats
     * @return list<string>
     */
    public function talkTabEventsOf(AgentContract $agent, array $chats): array
    {
        return $this->talkSignalsOf($agent, $chats, AddressedLineEvent::class);
    }

    /**
     * The broadcasts of a talk whose messages have it read again with that group of events.
     *
     * @param  AgentContract  $agent
     * @param  list<RecordReference>  $chats
     * @param  class-string  $messages
     * @return list<string>
     */
    private function talkSignalsOf(AgentContract $agent, array $chats, string $messages): array
    {
        $filters = InboxFilters::forActor($agent)->limit(self::INBOX_LIMIT);

        $inboxes = array_map(
            RecordReference::to(Inbox::class, ?),
            $this->inboxes->findMany($filters, new Ids()),
        );

        return [
            ...DataResolver::broadcastNamesAt([ChatEvent::class], $chats),
            DataResolver::broadcastNameAt(AgentEvent::class, RecordReference::toActor($agent->actorId)),
            ...DataResolver::broadcastNamesAt([$messages, MessageReactionEvent::class], $inboxes),
        ];
    }
}
