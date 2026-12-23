<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The choices of one more property a list is narrowed by, under their title in the menu of its filters; the first is no
 * filter.
 */
#[TypeScript]
final class ListFilterGroupData extends JournalData
{
    /**
     * @param  string  $title
     * @param  list<PageLinkData>  $choices
     */
    public function __construct(
        public readonly string $title,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $choices,
    ) {}
}
