<?php

declare(strict_types=1);

namespace Domain\Artifacts\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every word one file of a copy sends out.
 */
#[TypeScript]
final class ReleaseWordsData extends JournalData
{
    /**
     * @param  int  $position
     * @param  string  $caption
     * @param  list<ReleaseWordData>  $words
     */
    public function __construct(
        public readonly int $position,
        public readonly string $caption,
        #[DataCollectionOf(ReleaseWordData::class)]
        public readonly array $words,
    ) {}
}
