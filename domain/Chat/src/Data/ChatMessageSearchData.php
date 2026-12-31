<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a search of the chat found for its words, the newest first.
 */
#[TypeScript]
final class ChatMessageSearchData extends JournalData
{
    /**
     * @param  Option<string>  $words  none while nothing is searched for
     * @param  list<ChatMessageHitData>  $hits
     * @param  bool  $isCut  whether older messages hold the words as well
     */
    public function __construct(
        public readonly Option $words,
        #[DataCollectionOf(ChatMessageHitData::class)]
        public readonly array $hits,
        public readonly bool $isCut,
    ) {}
}
