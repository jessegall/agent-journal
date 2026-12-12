<?php

declare(strict_types=1);

namespace App\Http\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The menu behind a page header's ellipsis: its label and its actions.
 */
#[TypeScript]
final class PageMenuData extends Data
{
    /**
     * @param  list<PageActionData>  $actions
     */
    public function __construct(
        public readonly string $label,
        #[DataCollectionOf(PageActionData::class)]
        public readonly array $actions,
    ) {}
}
