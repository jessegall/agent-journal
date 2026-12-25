<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The address of a list page without a record chosen, and the filters it offers.
 */
#[TypeScript]
final class ListFiltersData extends JournalData
{
    /**
     * @param  string  $listHref
     * @param  list<PageLinkData>  $choices
     * @param  Option<ListSearchData>  $search  the list's search; none for a list that cannot be searched
     * @param  Option<PageNoticeData>  $noneHere  what the list shows when the filter that is on leaves nothing
     * @param  string  $filterLabel
     * @param  string  $removeLabel
     * @param  string  $clearHref  the list with no filter on
     * @param  list<ListFilterGroupData>  $groups  what else the list is narrowed by, each with one choice on
     * @param  Option<ListOwnerFilterData>  $owners  the chats it can be narrowed to; none for records that belong to nobody
     */
    public function __construct(
        public readonly string $listHref,
        #[DataCollectionOf(PageLinkData::class)]
        public readonly array $choices,
        public readonly Option $search,
        public readonly Option $noneHere,
        public readonly string $filterLabel,
        public readonly string $removeLabel,
        public readonly string $clearHref,
        #[DataCollectionOf(ListFilterGroupData::class)]
        public readonly array $groups,
        public readonly Option $owners = new None(),
    ) {}

    /**
     * The filters of a list, with what its menu calls them.
     *
     * @param  string  $listHref
     * @param  list<PageLinkData>  $choices
     * @param  ListSearchData|Option<ListSearchData>  $search
     * @param  Option<PageNoticeData>  $noneHere
     * @param  string|null  $clearHref  the list with no filter on; the first choice when nothing else narrows it
     * @param  list<ListFilterGroupData>  $groups
     * @param  Option<ListOwnerFilterData>  $owners
     * @return self
     */
    public static function ofChoices(
        string $listHref,
        array $choices,
        ListSearchData|Option $search,
        Option $noneHere = new None(),
        string|null $clearHref = null,
        array $groups = [],
        Option $owners = new None(),
    ): self {
        return self::from([
            'listHref' => $listHref,
            'choices' => $choices,
            'search' => $search,
            'noneHere' => $noneHere,
            'filterLabel' => __('core.list.filter_menu.filter'),
            'removeLabel' => __('core.list.filter_menu.remove'),
            'clearHref' => $clearHref ?? $choices[0]->href ?? $listHref,
            'groups' => $groups,
            'owners' => $owners,
        ]);
    }
}
