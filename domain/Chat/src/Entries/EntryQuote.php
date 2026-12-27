<?php

declare(strict_types=1);

namespace Domain\Chat\Entries;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Domain\Chat\Data\ChatAuthorData;
use Domain\Chat\Data\ChatReplyData;
use Domain\Chat\Data\RecordCardData;

/**
 * The words a reply to a card of the chat quotes: what stands on the card, and the record it is about.
 */
final readonly class EntryQuote
{
    /**
     * The most characters a quote takes of what was written.
     */
    private const int TEXT_LIMIT = 300;

    /**
     * The quote of a message between agents.
     *
     * @param  ChatAuthorData  $writer
     * @param  list<ChatAuthorData>  $readers
     * @param  RecordReference  $source  where the agent finds it whole: the message, or the agent it is about
     * @param  Option<string>  $text  what was written; none for a message without words
     * @return string
     */
    public static function ofTalk(
        ChatAuthorData $writer,
        array $readers,
        RecordReference $source,
        Option $text = new None(),
    ): string {
        $names = implode(', ', array_column($readers, 'name'));
        $start = $text->map(ChatReplyData::startOf(?, self::TEXT_LIMIT));

        return implode("\n", ["{$writer->name} → {$names} · {$source->toText()}", ...$start]);
    }

    /**
     * The quote of the card of a record.
     */
    public static function ofCard(RecordCardData $card, RecordReference $record): string
    {
        return "{$card->label}: {$card->title} · {$record->toText()}";
    }
}
