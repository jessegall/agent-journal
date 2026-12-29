<?php

declare(strict_types=1);

namespace Domain\Books\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\ListPagePagerData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One page of what was deleted from a book, and where it stands among the pages.
 */
#[TypeScript]
final class DeletedEntriesData extends JournalData
{
    /**
     * @param  list<DeletedEntryData>  $entries
     * @param  ListPagePagerData  $pager
     */
    public function __construct(
        #[DataCollectionOf(DeletedEntryData::class)]
        public readonly array $entries,
        public readonly ListPagePagerData $pager,
    ) {}
}
