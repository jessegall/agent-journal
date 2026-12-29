<?php

declare(strict_types=1);

namespace Domain\Chat\Support;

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
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\WorkMessageContents;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Agents\WorkToolCalls;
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
     * The messages between the child agent and its parent that stand in the chat, as far as the viewer may read them.
     *
     * @param  InboxContract  $chat
     * @param  string  $agentId
     * @return list<TalkMessageData>
     */
    public function talkIn(InboxContract $chat, string $agentId): array
    {
        $filters = WorkMessageFilters::withChild($agentId)->last(self::MOST_MESSAGES);
        $ids = $this->agents->findWorkMessages($filters, $this->contents)->keys()->values()->all();

        if ($ids === []) {
            return [];
        }

        $records = ChatMark::query()->readableBy($this->current->actor(), $chat)->workMessages($ids)->get();
        $page = new ChatEntryPage($records, new None(), false);

        $entries = new Collection($this->entries->listOf($chat, $page)->items);
        $written = $entries->whereInstanceOf(TalkEntryData::class);

        return array_values(TalkMessageData::collect($written->all()));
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
        $filters = InboxFilters::forActor($agent)->limit(self::INBOX_LIMIT);

        $inboxes = array_map(
            RecordReference::to(Inbox::class, ?),
            $this->inboxes->findMany($filters, new Ids()),
        );

        return [
            ...DataResolver::broadcastNamesAt([ChatEvent::class], $chats),
            DataResolver::broadcastNameAt(AgentEvent::class, RecordReference::toActor($agent->actorId)),
            ...DataResolver::broadcastNamesAt([MessageEvent::class, MessageReactionEvent::class], $inboxes),
        ];
    }
}
