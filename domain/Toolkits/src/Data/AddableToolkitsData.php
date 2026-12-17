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
     * @param  PageActionData  $newToolkit  opens the dialog of a new toolkit over the page
     * @param  list<ToolkitEntryListItemData>  $items
     */
    public function __construct(
        public readonly string $title,
        public readonly PageActionData $newToolkit,
        #[DataCollectionOf(ToolkitEntryListItemData::class)]
        public readonly array $items,
    ) {}
}
