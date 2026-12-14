<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The menu behind a page header's ellipsis: its label and its actions.
 */
#[TypeScript]
final class PageMenuData extends JournalData
{
    /**
     * @param  string  $label
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}
}
