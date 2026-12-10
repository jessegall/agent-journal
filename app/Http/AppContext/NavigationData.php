<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The side navigation: its entries, its groups, and the keys of the entries the page stands under.
 */
#[TypeScript]
final class NavigationData extends Data
{
    /**
     * @param  list<NavigationItemData>  $items
     * @param  list<NavigationGroupData>  $groups
     * @param  list<string>  $current
     */
    public function __construct(
        #[DataCollectionOf(NavigationItemData::class)]
        public readonly array $items,
        #[DataCollectionOf(NavigationGroupData::class)]
        public readonly array $groups,
        public readonly array $current,
    ) {}
}
