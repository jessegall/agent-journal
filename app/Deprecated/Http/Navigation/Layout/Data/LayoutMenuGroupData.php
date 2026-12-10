<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Layout\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Navigation\Layout\Data\LayoutMenuItemData;

/**
 * One group of a menu: its key, and its items in order, set apart from the next group by a separator.
 *
 * @deprecated
 */
#[TypeScript]
final class LayoutMenuGroupData extends Data
{
    /**
     * @param  list<LayoutMenuItemData>  $items
     */
    public function __construct(
        public readonly string $key,
        #[DataCollectionOf(LayoutMenuItemData::class)]
        public readonly array $items,
    ) {}
}
