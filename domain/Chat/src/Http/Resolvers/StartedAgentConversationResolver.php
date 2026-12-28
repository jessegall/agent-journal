<?php

declare(strict_types=1);

namespace Domain\Chat\Http\Resolvers;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Ids;
use App\Engine\Options\None;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Pages\Contracts\PageResolver;
use Domain\Chat\Data\TalkMessageData;
use Domain\Chat\Data\WorkMessageEntryData;
use Domain\Chat\Entries\ChatEntryReader;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Events\ChatEvent;
use Domain\Chat\Http\Requests\ChatRequest;
use Domain\Chat\Http\Requests\StartedAgentRequest;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\Events\AgentEvent;
use Domain\Core\Agents\WorkMessageContents;
use Domain\Core\Agents\WorkMessageFilters;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\Events\MessageEvent;
use Domain\Core\Inboxes\Events\MessageReactionEvent;
use Domain\Core\Inboxes\InboxFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Illuminate\Support\Collection;
use Override;

/**
 * What this child agent and the agent of the chat wrote each other.
 *
 * @implements PageResolver<list<TalkMessageData>>
 */
final readonly class StartedAgentConversationResolver implements PageResolver
{
    /**
     * The most inboxes of the child agent whose messages have the cards read again, the newest first.
     */
    private const int INBOX_LIMIT = 20;

    /**
     * How many of the newest messages with its parent the tab shows.
     */
    private const int MOST_MESSAGES = 200;

    public function __construct(
        private ChatRequest $chat,
        private StartedAgentRequest $child,
        private AgentsApi $agents,
        private WorkMessageContents $contents,
        private CurrentActor $current,
        private ChatEntryReader $entries,
        private InboxesApi $inboxes,
    ) {}

    /**
     * The messages in the same order as in the main chat.
     *
     * @return list<TalkMessageData>
     */
    #[Override]
    public function resolve(): array
    {
        $inbox = $this->chat->record();
        $agent = $this->child->record();
        $filters = WorkMessageFilters::withChild($agent->id)->last(self::MOST_MESSAGES);
        $ids = $this->agents->findWorkMessages($filters, $this->contents)->keys()->values()->all();

        if ($ids === []) {
            return [];
        }

        $records = ChatMark::query()->readableBy($this->current->actor(), $inbox)->workMessages($ids)->get();
        $page = new ChatEntryPage($records, new None(), false);

        $entries = new Collection($this->entries->listOf($inbox, $page)->items);
        $written = $entries->whereInstanceOf(WorkMessageEntryData::class);

        return array_values(TalkMessageData::collect($written->all()));
    }

    /**
     * The broadcasts after which the cards are read again: one is added to the chat, the child agent changes, or a
     * message in one of its inboxes does.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $agent = $this->child->record();

        $filters = InboxFilters::forActor($agent)->limit(self::INBOX_LIMIT);

        $inboxes = array_map(
            RecordReference::to(Inbox::class, ?),
            $this->inboxes->findMany($filters, new Ids()),
        );

        return [
            DataResolver::broadcastNameAt(ChatEvent::class, $this->chat->place()),
            DataResolver::broadcastNameAt(AgentEvent::class, RecordReference::toActor($agent->actorId)),
            ...DataResolver::broadcastNamesAt([MessageEvent::class, MessageReactionEvent::class], $inboxes),
        ];
    }
}
