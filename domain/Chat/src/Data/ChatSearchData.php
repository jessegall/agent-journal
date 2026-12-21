<?php

declare(strict_types=1);

namespace Domain\Chat\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The words of a search, where it looked, and the total and first hits returned by the tool.
 */
#[TypeScript]
final class ChatSearchData extends JournalData
{
    /**
     * The most hits a search mark shows inline.
     */
    public const int HIT_LIMIT = 5;

    /**
     * @param  string  $words
     * @param  string  $place
     * @param  int  $count
     * @param  list<ChatSearchHitData>  $hits
     */
    public function __construct(
        public readonly string $words,
        public readonly string $place,
        public readonly int $count,
        #[DataCollectionOf(ChatSearchHitData::class)]
        public readonly array $hits,
    ) {}
}
