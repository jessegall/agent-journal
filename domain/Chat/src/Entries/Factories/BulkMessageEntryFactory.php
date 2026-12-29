<?php

declare(strict_types=1);

namespace Domain\Chat\Entries\Factories;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Http\Data\TextBlockData;
use App\Http\Support\LineBreakStyle;
use App\Http\Support\SafeMarkdown;
use Domain\Chat\Data\BulkMessageEntryData;
use Domain\Chat\Data\BulkReceiverData;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Entries\Contracts\MarkEntryFactory;
use Domain\Chat\Entries\Dto\BulkReceiver;
use Domain\Chat\Entries\EntryAuthorList;
use Domain\Chat\Entries\EntryQuote;
use Domain\Chat\Models\ChatMark;
use Domain\Core\Inboxes\Models\Message;
use Override;

/**
 * Makes the entry of a message to several agents: its text once, with a line for each of them.
 */
final readonly class BulkMessageEntryFactory implements MarkEntryFactory
{
    /**
     * The most characters of the plain words, which a list shows in a line or two.
     */
    private const int TEXT_LIMIT = 300;

    /**
     * @param  EntryAuthorList  $authors
     * @param  array<string, non-empty-list<BulkReceiver>>  $receivers  by the id of the mark of their card
     * @param  array<string, string>  $shownTexts  the text each card shows, by the id of its mark
     */
    public function __construct(
        private EntryAuthorList $authors,
        private array $receivers,
        private array $shownTexts,
    ) {}

    /**
     * {@inheritDoc}
     *
     * @return Option<BulkMessageEntryData>
     */
    #[Override]
    public function entryOf(ChatMark $mark): Option
    {
        return Option::fromArraysValue($this->receivers, $mark->id)->map($this->entryWith($mark, ?));
    }

    /**
     * The entry of the card with its receivers, by the agent that wrote to them.
     *
     * @param  ChatMark  $mark
     * @param  non-empty-list<BulkReceiver>  $receivers
     * @return BulkMessageEntryData
     */
    private function entryWith(ChatMark $mark, array $receivers): BulkMessageEntryData
    {
        $first = $receivers[0]->message;
        $shownText = $this->shownTexts[$mark->id];
        $writer = $this->authors->authorOf($mark->actor_id);
        $readers = ChatAuthorData::ofName(trans_choice('chat.bulk_message.agents', count($receivers)));
        $source = RecordReference::to(Message::class, $first->id);

        return BulkMessageEntryData::from([
            ...$this->authors->valuesOf($mark),
            'text' => ChatReplyData::startOf($shownText, self::TEXT_LIMIT),
            'bulkId' => $mark->bulkId(),
            'html' => SafeMarkdown::htmlOf($shownText, LineBreakStyle::Kept),
            'textBlocks' => TextBlockData::listOf($shownText, $mark->id, LineBreakStyle::Kept),
            'requestsAnswer' => $first->requestsAnswer,
            'receivers' => array_map($this->lineOf(...), $receivers),
            'quote' => EntryQuote::ofTalk($writer, [$readers], $source, new Some($first->body)),
        ]);
    }

    /**
     * The line of the receiver.
     */
    private function lineOf(BulkReceiver $receiver): BulkReceiverData
    {
        return BulkReceiverData::ofReceiver($receiver, $this->authors->authorOf($receiver->actorId));
    }
}
