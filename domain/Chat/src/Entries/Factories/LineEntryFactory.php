<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatMarkEntryData;
use Domain\Chat\Data\ChatSearchData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryRecordList;
use Domain\Chat\Models\ChatMark;
use Domain\Chat\Support\MarkSummary;
use Domain\Chat\Support\ToolMarkReader;
use Domain\Core\Inboxes\Models\Inbox;
use Override;

/**
 * Makes the entry of each mark that shows as one quiet line.
 */
final readonly class LineEntryFactory implements MarkEntryFactory
{
    /**
     * @param  EntryAuthorList  $authors
     * @param  EntryRecordList  $records
     * @param  MarkSummary  $summaries
     * @param  ToolMarkReader  $marks
     * @param  array<string, ChatSearchData>  $searches  what the viewer may read of each search, by the id of its mark
     */
    public function __construct(
        private EntryAuthorList $authors,
        private EntryRecordList $records,
        private MarkSummary $summaries,
        private ToolMarkReader $marks,
        private array $searches,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<ChatMarkEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        foreach ($mark->record() as $record) {
            if ($this->records->isWithheld($record)) {
                return new None();
            }
        }

        $resource = $mark->asResource();
        $address = $this->addressOf($mark);

        $entry = ChatMarkEntryData::from($this->authors->headOf($mark), [
            'text' => $this->summaries->title($mark->text(), $mark->calledTool()),
            'isByViewer' => $this->authors->isViewer($mark->actor_id),
            'icon' => $mark->shownIcon(),
            'details' => $this->summaries->publicDetails($resource),
            'dialogHeight' => $this->marks->dialogHeightOf($resource),
            'isBoundary' => $this->marks->isBoundary($resource),
            'isRunning' => $this->marks->isRunning($resource),
            'isInline' => $mark->is_inline,
            'href' => $address,
            'groupLine' => $this->marks->groupLineOf($resource),
            'panelHref' => $address->filter(fn (): bool => $this->marks->opensPanel($resource)),
            'search' => Option::fromArraysValue($this->searches, $mark->id),
        ]);

        return new Some($entry);
    }

    /**
     * The address that opens the record of the mark beside the chat, or the chat it names; none for a mark of no record
     * or one that is gone.
     *
     * @param  ChatMark  $mark
     * @return Option<string>
     */
    private function addressOf(ChatMark $mark): Option
    {
        foreach ($mark->openedRecord()->filter(self::isChat(...)) as $chat) {
            return new Some(route('chats.show', $chat->id, absolute: false));
        }

        return $mark->openedRecord()
            ->filter(fn (RecordReference $record): bool => $this->records->cardOf($record)->isDefined())
            ->flatMap($this->records->addressOf($mark->inbox_id, ?));
    }

    /**
     * Whether the record is a chat, which opens in the place of this one.
     */
    private static function isChat(RecordReference $record): bool
    {
        return $record->isOf(Inbox::class);
    }
}
