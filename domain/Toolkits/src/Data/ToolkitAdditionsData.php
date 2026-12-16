<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every toolkit as it can be added to an image where there is no list beside it, such as on a phone.
 */
#[TypeScript]
final class ToolkitAdditionsData extends JournalData
{
    /**
     * @param  list<ToolkitEntryListItemData>  $items
     */
    public function __construct(
        #[DataCollectionOf(ToolkitEntryListItemData::class)]
        public readonly array $items,
    ) {}
}
