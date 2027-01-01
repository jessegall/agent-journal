<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Domains\Contracts\WrittenText;
use App\Http\Support\RecordNumberWriter;
use Domain\Chat\Dto\StartedAgentTalk;
use Domain\Chat\Entries\Dto\BulkReceiver;
use Domain\Chat\Entries\Dto\ChatEntryPage;
use Domain\Chat\Entries\Dto\MarkedMessage;
use Domain\Chat\Entries\Factories\AgentChangeEntryFactory;
use Domain\Chat\Entries\Factories\AgentMessageEntryFactory;
use Domain\Chat\Entries\Factories\BulkMessageEntryFactory;
use Domain\Chat\Entries\Factories\CardEntryFactory;
use Domain\Chat\Entries\Factories\LineEntryFactory;
use Domain\Chat\Entries\Factories\MessageEntryFactory;
use Domain\Chat\Entries\Factories\MomentEntryFactory;
use Domain\Chat\Entries\Factories\WorkMessageEntryFactory;
use Domain\Chat\Support\InsertedTextNames;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Support\RecordMomentRegistry;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Chat\Support\WrittenPlaceReader;
use Domain\Core\Inboxes\Contracts\InboxContract;
use Domain\Core\Inboxes\Contracts\MessageContract;
use Illuminate\Support\Collection;

/**
 * Reads at once what the entries of a page of a chat are made with: their authors, records, texts and talks.
 */
final readonly class ChatEntryFactoryReader
{
    public function __construct(
        private EntryAuthorReader $authors,
        private EntryRecordReader $records,
        private MarkedMessageReader $agentMessages,
        private StartedAgentTalkReader $talks,
        private BulkMessageReader $bulkMessages,
        private RecordMomentRegistry $moments,
        private RecordNumberWriter $numbers,
        private InsertedTextNames $insertedTexts,
        private MarkSummary $summaries,
        private ToolMarkReader $marks,
        private ShownSearchReader $searches,
        private WrittenPlaceReader $writtenPlaces,
        private ReportedRecordReader $reported,
    ) {}

    /**
     * What makes the entries of the page as the viewer sees them.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  string  $viewerId
     * @param  bool  $isAgentAway
     * @param  list<string>  $missedIds  the replies to the viewer and the important messages that were not on the screen yet
     * @return ChatEntryFactory
     */
    public function factoryFor(
        InboxContract $inbox,
        ChatEntryPage $page,
        Collection $messages,
        string $viewerId,
        bool $isAgentAway,
        array $missedIds = [],
    ): ChatEntryFactory {
        $factories = $this->factoriesFor($inbox, $page, $messages, [$viewerId], $isAgentAway, $missedIds);

        return $factories[$viewerId];
    }

    /**
     * The factories for these viewers, with the shared reads of the entries made once.
     *
     * @param  InboxContract  $inbox
     * @param  ChatEntryPage  $page
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  non-empty-list<string>  $viewerIds
     * @param  bool  $isAgentAway
     * @param  list<string>  $missedIds
     * @return array<string, ChatEntryFactory>
     */
    public function factoriesFor(
        InboxContract $inbox,
        ChatEntryPage $page,
        Collection $messages,
        array $viewerIds,
        bool $isAgentAway,
        array $missedIds = [],
    ): array {
        $marked = $this->agentMessages->messagesOf($page->marks());
        $talks = $this->talks->talksOf($page->marks());
        $receivers = $this->bulkMessages->receiversOf($page->marks());

        $shownRecords = $page->shownRecords();
        $shownTexts = $this->textsOf($messages, $marked, $talks, $receivers);
        $actorIds = self::actorIdsOf($page, $messages, $marked, $talks, $receivers);
        $authors = $this->authors->authorsFor($actorIds, $viewerIds);
        $records = $this->records->recordsOf($inbox, $shownRecords, array_keys($messages->all()));
        $memberIds = $inbox->memberActorIds();
        $moments = $this->moments->momentsOf($shownRecords);
        $reported = $this->reported->namedFor($page->reportedRecords(), $viewerIds);
        $factories = [];

        foreach ($viewerIds as $viewerId) {
            $searches = $this->searches->searchesOf($page->marks(), $viewerId);
            $isMember = in_array($viewerId, $memberIds, true);

            $factories[$viewerId] = new ChatEntryFactory(
                new MessageEntryFactory(
                    $authors[$viewerId],
                    $records,
                    $shownTexts,
                    $isAgentAway,
                    $missedIds,
                    $this->writtenPlaces,
                ),
                new AgentMessageEntryFactory($authors[$viewerId], $marked, $shownTexts),
                new WorkMessageEntryFactory($authors[$viewerId], $talks, $shownTexts),
                new BulkMessageEntryFactory($authors[$viewerId], $receivers, $shownTexts),
                new AgentChangeEntryFactory($authors[$viewerId], $reported[$viewerId]),
                new MomentEntryFactory($authors[$viewerId], $records, $moments),
                new CardEntryFactory($authors[$viewerId], $records),
                new LineEntryFactory($authors[$viewerId], $records, $this->summaries, $this->marks, $searches),
                $isMember,
            );
        }

        return $factories;
    }

    /**
     * Everyone the entries of the page name, each once.
     *
     * @param  ChatEntryPage  $page
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  array<string, MarkedMessage>  $marked
     * @param  array<string, StartedAgentTalk>  $talks
     * @param  array<string, non-empty-list<BulkReceiver>>  $receivers
     * @return list<string>
     */
    private static function actorIdsOf(
        ChatEntryPage $page,
        Collection $messages,
        array $marked,
        array $talks,
        array $receivers,
    ): array {
        $all = $messages->concat(array_map(static fn (MarkedMessage $one): MessageContract => $one->message, $marked));
        $quotes = $all->flatMap(static fn (MessageContract $message): array => [...$message->quotedMessage()]);
        $childIds = array_map(static fn (StartedAgentTalk $talk): string => $talk->child->actorId, $talks);
        $receiverIds = array_column(array_merge(...array_values($receivers)), 'actorId');

        $askerIds = $messages->flatMap(static fn (MessageContract $message): array => [...$message->writtenForActorId]);

        return $messages->concat($quotes)->pluck('actorId')
            ->concat($askerIds)
            ->concat($page->marks()->pluck('actor_id'))
            ->concat(array_merge(...array_column($marked, 'memberIds')))
            ->concat($childIds)
            ->concat($receiverIds)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * The words of the messages and talks as a user reads them, by the id of their
     * message or mark.
     *
     * @param  Collection<string, covariant MessageContract>  $messages
     * @param  array<string, MarkedMessage>  $marked
     * @param  array<string, StartedAgentTalk>  $talks
     * @param  array<string, non-empty-list<BulkReceiver>>  $receivers
     * @return array<string, string>
     */
    private function textsOf(Collection $messages, array $marked, array $talks, array $receivers): array
    {
        $bodies = $messages->map(static fn (MessageContract $message): string => $message->body)->all();

        $talkBodies = array_map(
            static fn (StartedAgentTalk $talk): string => $talk->content->textOr(WrittenText::EMPTY_TEXT),
            $talks,
        );

        $bulkBodies = array_map(static fn (array $all): string => $all[0]->message->body, $receivers);
        $markedBodies = array_map(static fn (MarkedMessage $one): string => $one->message->body, $marked);

        $all = [...$bodies, ...$markedBodies, ...$talkBodies, ...$bulkBodies];

        return $this->insertedTexts->textsOf($this->numbers->textsOf($all));
    }
}
