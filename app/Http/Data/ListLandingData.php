<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a list shows beside it while none of its records is chosen, its landing page: the list's title, a card for each
 * way to add, and the sections of what needs you, what runs now and what changed.
 */
#[TypeScript]
final class ListLandingData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string|Optional  $line
     * @param  list<WayData>  $ways
     * @param  list<ReaderSectionData>  $sections
     */
    public function __construct(
        public readonly string $title,
        public readonly string|Optional $line,
        #[DataCollectionOf(WayData::class)]
        public readonly array $ways,
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections,
    ) {}
}
