<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record shown under a journal search, with the address it opens and the messages or the line that hold the words.
 */
#[TypeScript]
final class ChatSearchHitData extends JournalData
{
    /**
     * @param  string  $title
     * @param  Option<string>  $href
     * @param  Option<string>  $record  its type and id; none for a search kept by an earlier version
     * @param  Option<string>  $line  the text around the words; none when they stand in the title
     * @param  int  $messageCount  how many of its messages hold the words, also those that are not listed
     * @param  list<ChatSearchMessageData>  $messages  the newest first
     */
    public function __construct(
        public readonly string $title,
        public readonly Option $href,
        public readonly Option $record = new None(),
        public readonly Option $line = new None(),
        public readonly int $messageCount = 0,
        #[DataCollectionOf(ChatSearchMessageData::class)]
        public readonly array $messages = [],
    ) {}

    /**
     * The record it shows; none for a search kept by an earlier version.
     *
     * @return Option<RecordReference>
     */
    public function reference(): Option
    {
        return $this->record->flatMap(RecordReference::findInText(...));
    }
}
