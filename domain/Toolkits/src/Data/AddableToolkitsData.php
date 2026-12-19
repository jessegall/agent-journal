<?php

declare(strict_types=1);

namespace Domain\Toolkits\Data;

use App\Engine\Data\JournalData;
use App\Http\Data\PageActionData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Every toolkit as it can be added to an image where there is no list beside it, such as on a phone.
 */
#[TypeScript]
final class AddableToolkitsData extends JournalData
{
    /**
     * @param  string  $title
     * @param  PageActionData  $openToolkits  goes to the page where toolkits are made
     * @param  list<ToolkitEntryListItemData>  $items
     */
    public function __construct(
        public readonly string $title,
        public readonly PageActionData $openToolkits,
        #[DataCollectionOf(ToolkitEntryListItemData::class)]
        public readonly array $items,
    ) {}
}
