<?php

declare(strict_types=1);

namespace App\Http\AppContext;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The side navigation, sent once per client: its entries, of which the settings are always the last, and its groups.
 */
#[TypeScript]
final class NavigationData extends JournalData
{
    /**
     * @param  non-empty-list<NavigationItemData>  $items
     * @param  list<NavigationGroupData>  $groups
     */
    public function __construct(
        #[DataCollectionOf(NavigationItemData::class)]
        public readonly array $items,
        #[DataCollectionOf(NavigationGroupData::class)]
        public readonly array $groups,
    ) {}
}
