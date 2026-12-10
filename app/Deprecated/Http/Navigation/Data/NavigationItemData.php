<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Navigation\Data;

use App\Engine\Pages\Enums\Icon;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Http\Navigation\Data\NavigationItemData;

/**
 * One visible navigation item with its visible children: where it links (its page, or its first visible descendant),
 * its group, whether it sits at the bottom or only in the command palette, and whether a count may follow it.
 *
 * @deprecated
 */
#[TypeScript]
final class NavigationItemData extends Data
{
    /**
     * @param  list<NavigationItemData>  $children
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        #[DataCollectionOf(NavigationItemData::class)]
        public readonly array $children,
        public readonly bool $isAtBottom,
        public readonly bool $isCounted,
        public readonly bool $isInSidebar,
        public readonly Icon|Optional $icon = new Optional(),
        public readonly string|Optional $url = new Optional(),
        public readonly string|Optional $group = new Optional(),
    ) {}
}
