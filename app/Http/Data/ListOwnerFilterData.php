<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Http\Dto\OwnerFilter;
use App\Http\Support\ListPageAddress;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The chats and the other groups a list can be narrowed to, in a menu of their own that is searched; the first choice is
 * all of them.
 */
#[TypeScript]
final class ListOwnerFilterData extends JournalData
{
    /**
     * @param  string  $title
     * @param  string  $searchLabel
     * @param  string  $allLabel  what the menu of the filters says while none is chosen
     * @param  list<ListOwnerChoiceData>  $choices
     */
    public function __construct(
        public readonly string $title,
        public readonly string $searchLabel,
        public readonly string $allLabel,
        #[DataCollectionOf(ListOwnerChoiceData::class)]
        public readonly array $choices,
    ) {}

    /**
     * The choices of the filter, each with its link.
     */
    public static function of(OwnerFilter $filter, ListPageAddress $address): self
    {
        $all = ListOwnerChoiceData::from([
            'label' => __('core.list.owner_filter.all_chats'),
            'href' => $address->withoutOwner(),
            'isCurrent' => $filter->chosen->isEmpty(),
            'count' => $filter->total(),
        ]);

        $choices = [];

        foreach ($filter->choices as $choice) {
            $choices[] = ListOwnerChoiceData::ofGroup(
                $choice->group,
                $address->ofOwner($choice->group->key),
                $filter->isChosen($choice),
                $choice->total(),
            );
        }

        return self::from([
            'title' => __('core.list.owner_filter.title'),
            'searchLabel' => __('core.list.owner_filter.search'),
            'allLabel' => __('core.list.owner_filter.all'),
            'choices' => [$all, ...$choices],
        ]);
    }
}
