<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\PageComponentData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What a list shows beside it while none of its records is chosen, its landing page: a line of counts, a card for
 * each way to add, and the sections of what needs you, what runs now and what changed. A page that shows something else
 * there names its own component.
 */
#[TypeScript]
class ListLandingData extends JournalData
{
    /**
     * @param  string|Optional  $line
     * @param  list<WayData>  $ways
     * @param  list<ReaderSectionData>  $sections
     * @param  PageComponentData|Optional  $component  what is drawn in place of all of it
     */
    public function __construct(
        public readonly string|Optional $line,
        #[DataCollectionOf(WayData::class)]
        public readonly array $ways,
        #[DataCollectionOf(ReaderSectionData::class)]
        public readonly array $sections,
        public readonly PageComponentData|Optional $component = new Optional(),
    ) {}
}
