<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a list shows in its place while it has no records, its start page, and beside it while none is chosen, its
 * landing page: the list's mark and title, what the list is for, a card for each way to add, and the sections of what
 * needs you, what runs now and what changed.
 */
#[TypeScript]
final class ListLandingData extends JournalData
{
    /**
     * @param  Icon  $icon
     * @param  string  $title
     * @param  string|Optional  $line
     * @param  string  $startTitle
     * @param  string  $startLine
     * @param  list<WayData>  $ways
     * @param  list<ReaderSectionData>  $sections
     */
    public function __construct(
        public readonly Icon $icon,
        public readonly string $title,
        public readonly string|Optional $line,
        public readonly string $startTitle,
        public readonly string $startLine,
        #[DataCollectionOf(WayData::class)]
        public readonly array $ways,
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections,
    ) {}
}
