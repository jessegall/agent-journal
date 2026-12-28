<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Resolvers;

use App\Engine\Domains\ActorIds;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use App\Http\Attributes\DataResolver;
use App\Http\Data\PanelItemData;
use App\Http\Data\PanelListData;
use App\Http\Pages\Contracts\PageResolver;
use App\Http\Support\PanelListEntry;
use App\Http\Support\PanelListReader;
use Domain\Chat\ChatDomain;
use Domain\Chat\Events\StartedAgentAddedEvent;
use Domain\Core\Agents\AgentFilters;
use Domain\Core\Agents\Contracts\AgentsApi;
use Domain\Core\Agents\InboxSubject;
use Domain\Core\Inboxes\Contracts\InboxesApi;
use Domain\Core\Inboxes\InboxMemberFilters;
use Domain\Core\Inboxes\Models\Inbox;
use Domain\Documents\Data\DocumentPanelItemData;
use Domain\Documents\Enums\DocumentType;
use Domain\Documents\Events\DocumentWriterEvent;
use Domain\Documents\Http\Requests\ChatReportsRequest;
use Domain\Documents\Models\Document;
use Override;

/**
 * Lists the reports the agents of a chat and the agents they started handed in, the newest first.
 *
 * @implements PageResolver<PanelListData>
 */
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class ChatReportsResolver implements PageResolver
{
    /**
     * The most reports the tab lists.
     */
    private const int LIMIT = 200;

    public function __construct(
        private ChatReportsRequest $chat,
        private InboxesApi $inboxes,
        private AgentsApi $agents,
        private PanelListReader $lists,
    ) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function resolve(): PanelListData
    {
        $reports = Document::offeredQuery()->forType(DocumentType::Report)
            ->writtenBy($this->writerIds())
            ->latest('id')
            ->limit(self::LIMIT)
            ->select('id')
            ->get();

        return $this->lists->listOf($reports->map(PanelListEntry::ofUngroupedRecord(...))->values()->all(), $this->itemsOf(...));
    }

    /**
     * The broadcasts of what these agents write and change, and of another one that is started in the chat.
     *
     * @return list<string>
     */
    public function reloadEvents(): array
    {
        $actors = array_map(RecordReference::toActor(...), $this->writerIds());

        $chat = RecordReference::to(Inbox::class, $this->chat->recordId());

        return [
            ...DataResolver::broadcastNamesAt([StartedAgentAddedEvent::class], [$chat]),
            ...DataResolver::broadcastNamesAt([DocumentWriterEvent::class], $actors),
        ];
    }

    /**
     * The reports with these ids as items that open in the panel.
     *
     * @param  list<string>  $ids
     * @return list<PanelItemData>
     */
    private function itemsOf(array $ids): array
    {
        $inboxId = $this->chat->recordId();
        $reports = Document::offeredQuery()->forPanelList()->findMany($ids);

        return $reports
            ->map(static fn (Document $report): PanelItemData => DocumentPanelItemData::fromDocument($report)->opensAt(
                route('chats.documents.show', [
                    'inbox' => $inboxId,
                    'record' => $report->id,
                ]),
            ))
            ->values()
            ->all();
    }

    /**
     * The agents of the chat and those started there.
     *
     * @return list<string>
     */
    private function writerIds(): array
    {
        return once(function (): array {
            $inboxId = $this->chat->recordId();
            $memberIds = $this->inboxes->findMembers(InboxMemberFilters::inInbox($inboxId), new ActorIds());
            $filters = AgentFilters::startedIn(InboxSubject::of($inboxId));

            return array_values(array_unique([...$memberIds, ...$this->agents->findMany($filters, new ActorIds())]));
        });
    }
}
