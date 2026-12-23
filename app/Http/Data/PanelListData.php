<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use Inertia\MergeProp;
use Inertia\PropertyContext;
use Inertia\ProvidesInertiaProperty;
use Override;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The list of a panel beside a page: which items it shows, group by group, with how many older ones each group has. Of
 * the items themselves it brings only those the panel does not hold yet, which the page merges with the ones it has.
 */
#[TypeScript]
final class PanelListData extends JournalData implements ProvidesInertiaProperty
{
    /**
     * @param  list<PanelItemData>  $items
     * @param  list<string>  $keys  the keys of every item it shows, group by group
     * @param  array<string, int>  $olderCounts  how many items each group leaves out, by its key; 0 for one shown whole
     */
    public function __construct(
        #[DataCollectionOf(PanelItemData::class)]
        public readonly array $items,
        public readonly array $keys,
        public readonly array $olderCounts,
    ) {}

    /**
     * The list as a page is sent it, its items merged by their keys. The prop around it stays live, as only the items
     * within it merge.
     *
     * @param  PropertyContext  $prop
     * @return array<string, mixed>
     */
    #[Override]
    public function toInertiaProperty(PropertyContext $prop): array
    {
        $list = $this->toArray();

        return [
            ...$list,
            'items' => new MergeProp($list['items'])->matchOn('key'),
        ];
    }
}
