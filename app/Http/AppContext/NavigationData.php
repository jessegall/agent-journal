<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The side navigation, sent once per client: its pages, of which those of the journal itself are always the last, its
 * groups, and what stands in the sidebar in its order.
 */
#[TypeScript]
final class NavigationData extends JournalData
{
    /**
     * @param  non-empty-list<NavigationItemData>  $items
     * @param  list<NavigationGroupData>  $groups
     * @param  list<NavigationPlaceData>  $places
     */
    public function __construct(
        #[DataCollectionOf(NavigationItemData::class)]
        public readonly array $items,
        #[DataCollectionOf(NavigationGroupData::class)]
        public readonly array $groups,
        #[DataCollectionOf(NavigationPlaceData::class)]
        public readonly array $places,
    ) {}
}
