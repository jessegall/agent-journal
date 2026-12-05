<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage;

use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Http\Pages\ChildPages\ProvidesChildPages;
use App\Http\Pages\ListPage\Contracts\ItemFilter;
use App\Http\Pages\ListPage\Contracts\ItemSearch;
use App\Http\Pages\ListPage\Contracts\ListFilter;
use App\Http\Pages\ListPage\Contracts\SearchProvider;
use App\Http\Pages\ListPage\Data\FormData;
use App\Http\Pages\ListPage\Data\ListPageItemData;
use App\Http\Pages\ListPage\Data\ListPageLayoutData;
use App\Http\Pages\ListPage\Data\ListPagePagerData;
use App\Http\Pages\ListPage\Data\ListPageSearchData;
use App\Http\Pages\ListPage\Data\PageActionSetData;
use App\Http\Pages\ListPage\Data\PageComponentData;
use App\Http\Pages\ListPage\Data\PageLinkData;
use App\Http\Pages\ListPage\Data\PageNoticeData;
use App\Http\Pages\PageObject;
use BackedEnum;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Optional;

/**
 * A list page's page object. A page names its title, the query of its rows, how a row shows each model, its search
 * provider, its filter enum, its actions and its texts; the list page searches, filters and pages the query itself and
 * sends the whole configuration of the list page layout as its layout.
 *
 * @template TItem
 */
abstract class ListPage extends PageObject implements ChildPageProvider
{
    use ProvidesChildPages;

    private const int PAGE_SIZE = 50;

    private const string SEARCH_PARAMETER = 'q';

    private const string FILTER_PARAMETER = 'filter';

    private const string PAGE_PARAMETER = 'page';

    #[Computed]
    public ListPageLayoutData $layout {
        get => $this->layout ??= $this->layoutOf();
    }

    /**
     * The page's title.
     */
    abstract protected function title(): string;

    /**
     * The request the page is read with, taken anew each time so a long-running server never keeps one.
     */
    private function request(): Request
    {
        return Container::getInstance()->make(Request::class);
    }

    /**
     * Every row the page may list, in the order it lists them, before searching, filtering and paging: a database
     * query, or an item query over rows held in memory.
     *
     * @return Builder<covariant Model>|ItemQuery<TItem>
     */
    abstract protected function query(): Builder|ItemQuery;

    /**
     * The rows of one page of items, made together so a page reads what they show in one go.
     *
     * @param  Collection<int, TItem>  $items
     * @return list<ListPageItemData>
     */
    abstract protected function rowsOf(Collection $items): array;

    /**
     * The notice the page shows while its list holds nothing.
     */
    abstract protected function emptyNotice(): PageNoticeData;

    /**
     * What the reader shows while no row is chosen; null for a page with no reader.
     */
    protected function startNotice(): PageNoticeData|Optional
    {
        return Optional::create();
    }

    /**
     * The actions the page offers above its list.
     */
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::from([]);
    }

    /**
     * @return list<PageLinkData>
     */
    protected function views(): array
    {
        return [];
    }

    /**
     * The dialogs the page's actions open to make a new record, each by its name.
     *
     * @return list<FormData>
     */
    protected function creationForms(): array
    {
        return [];
    }

    /**
     * A line the page shows under its title, or none.
     */
    protected function note(): string|null
    {
        return null;
    }

    /**
     * The key of the row the reader shows, or none.
     */
    protected function selectedKey(): string|null
    {
        return null;
    }

    /**
     * The query parameters a new search or filter clears besides the page, such as the chosen row.
     *
     * @return list<string>
     */
    protected function clearedOnSearch(): array
    {
        return [];
    }

    /**
     * The label of the search field; null shows no field and searches only words given from outside the page.
     */
    protected function searchLabel(): string|null
    {
        return 'Search';
    }

    /**
     * The class that narrows the query to the words searched for: a search provider for a database query, an item search
     * for an item query; null for a page with no search.
     *
     * @return class-string<SearchProvider|ItemSearch<TItem>>|null
     */
    protected function searchProvider(): string|null
    {
        return null;
    }

    /**
     * The enum of the page's filters (list filters for a database query, item filters for an item query), its case of
     * value '' or else its first case shown when none is chosen; null for a page with no filters.
     *
     * @return class-string<ListFilter&BackedEnum>|class-string<ItemFilter<TItem>&BackedEnum>|null
     */
    protected function filterType(): string|null
    {
        return null;
    }

    /**
     * The page's own row component, by its path from its owner's resources/js folder; null for the default row.
     */
    protected function rowComponent(): string|null
    {
        return null;
    }

    /**
     * The component drawn in the reader slot beside the list; null for the start notice. A child page names its own.
     */
    protected function slotComponent(): PageComponentData|null
    {
        return null;
    }

    /**
     * A row's address with the list's search and filter kept, so going back shows the same list.
     */
    protected function keepingListQuery(string $href): string
    {
        $listQuery = $this->request()->only([self::SEARCH_PARAMETER, self::FILTER_PARAMETER]);
        $kept = array_filter($listQuery, $this->isGiven(...));

        if ($kept === []) {
            return $href;
        }

        $separator = str_contains($href, '?') ? '&' : '?';

        return $href.$separator.http_build_query($kept);
    }

    private function layoutOf(): ListPageLayoutData
    {
        $matching = $this->matching();
        $total = (clone $matching)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $page = min(max(1, $this->request()->integer(self::PAGE_PARAMETER, 1)), $lastPage);
        /**
         * @var Collection<int, TItem> $items
         */
        $items = $matching->forPage($page, self::PAGE_SIZE)->get();
        $rows = $this->rowsOf($items);

        return new ListPageLayoutData(
            title: $this->title(),
            total: $total,
            isBlank: $total === 0 && $this->isUnnarrowed(),
            items: $rows,
            selectedKey: $this->selectedKey(),
            listHref: $this->listHref(),
            actions: $this->actions(),
            views: $this->views(),
            filters: $this->filters(),
            search: $this->search(),
            pager: new ListPagePagerData($page, $lastPage, self::PAGE_PARAMETER),
            note: $this->note(),
            empty: $this->emptyNotice(),
            start: $this->startNotice(),
            rowComponent: $this->rowComponentData(),
            slotComponent: $this->slotComponentData(),
            forms: $this->creationForms(),
        );
    }

    /**
     * @return Builder<covariant Model>|ItemQuery<TItem>
     */
    private function matching(): Builder|ItemQuery
    {
        $query = $this->query();
        $words = $this->searchWords();
        $provider = $this->searchProvider();
        $filter = $this->chosenFilter();

        if ($provider !== null && $words !== '') {
            $this->searchIn($query, Container::getInstance()->make($provider), $words);
        }

        if ($filter !== null) {
            $this->narrowBy($query, $filter);
        }

        return $query;
    }

    /**
     * @param  Builder<covariant Model>|ItemQuery<TItem>  $query
     * @param  SearchProvider|ItemSearch<TItem>  $search
     */
    private function searchIn(Builder|ItemQuery $query, SearchProvider|ItemSearch $search, string $words): void
    {
        if ($query instanceof ItemQuery && $search instanceof ItemSearch) {
            $query->where(fn (mixed $item): bool => $search->matches($item, $words));
        }

        if ($query instanceof Builder && $search instanceof SearchProvider) {
            $search->searchFor($query, $words);
        }
    }

    /**
     * @param  Builder<covariant Model>|ItemQuery<TItem>  $query
     * @param  ListFilter|ItemFilter<TItem>  $filter
     */
    private function narrowBy(Builder|ItemQuery $query, ListFilter|ItemFilter $filter): void
    {
        if ($query instanceof ItemQuery && $filter instanceof ItemFilter) {
            $query->where($filter->passes(...));
        }

        if ($query instanceof Builder && $filter instanceof ListFilter) {
            $filter->narrow($query);
        }
    }

    /**
     * The words the list is searched for now.
     */
    protected function searchWords(): string
    {
        return trim($this->request()->string(self::SEARCH_PARAMETER)->toString());
    }

    /**
     * Whether the list shows everything it holds: no words searched for and no filter chosen.
     */
    private function isUnnarrowed(): bool
    {
        $chosen = $this->request()->string(self::FILTER_PARAMETER)->toString();

        return $this->searchWords() === '' && $chosen === '';
    }

    /**
     * @return (ListFilter&BackedEnum)|(ItemFilter<TItem>&BackedEnum)|null
     */
    private function chosenFilter(): ListFilter|ItemFilter|null
    {
        $type = $this->filterType();

        if ($type === null) {
            return null;
        }

        $chosen = $this->request()->string(self::FILTER_PARAMETER)->toString();

        return $type::tryFrom($chosen) ?? $type::cases()[0];
    }

    private function search(): ListPageSearchData|Optional
    {
        if ($this->searchProvider() === null) {
            return Optional::create();
        }

        $clears = [
            self::PAGE_PARAMETER,
            ...$this->clearedOnSearch(),
        ];

        $label = $this->searchLabel();
        $words = $this->searchWords();

        if ($label === null) {
            return ListPageSearchData::outside($words, self::SEARCH_PARAMETER, $clears);
        }

        return ListPageSearchData::field($label, $words, self::SEARCH_PARAMETER, $clears);
    }

    /**
     * The list's filters as links: by default one for each case of the page's filter enum; a page whose filters are not
     * a fixed set, such as whose runs it shows, gives its own and narrows its query itself.
     *
     * @return list<PageLinkData>
     */
    protected function filters(): array
    {
        $type = $this->filterType();

        if ($type === null) {
            return [];
        }

        return array_map($this->filterLinkOf(...), $type::cases());
    }

    /**
     * @param  (ListFilter&BackedEnum)|(ItemFilter<TItem>&BackedEnum)  $filter
     */
    private function filterLinkOf(ListFilter|ItemFilter $filter): PageLinkData
    {
        $href = $this->hrefWith([self::FILTER_PARAMETER => (string) $filter->value]);

        return new PageLinkData($filter->label(), $href, $filter === $this->chosenFilter());
    }

    /**
     * The list's own address: the page with its search and filter, but no page number and no chosen row.
     */
    private function listHref(): string
    {
        return $this->hrefWith([]);
    }

    /**
     * The page's address with its search and filter kept, the given parameters set, and the page and chosen row cleared.
     *
     * @param  array<string, string>  $parameters
     */
    private function hrefWith(array $parameters): string
    {
        $kept = $this->request()->only([self::SEARCH_PARAMETER, self::FILTER_PARAMETER]);
        $query = array_filter([...$kept, ...$parameters], $this->isGiven(...));
        $separator = $query === [] ? '' : '?';

        return $this->request()->url().$separator.http_build_query($query);
    }

    private function isGiven(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }

    private function rowComponentData(): PageComponentData|Optional
    {
        $path = $this->rowComponent();

        if ($path === null) {
            return Optional::create();
        }

        return $this->relativeComponent($path);
    }

    /**
     * A component of the page's owner, core or a domain, by its path from that owner's resources/js folder.
     */
    protected function relativeComponent(string $path): PageComponentData
    {
        return new PageComponentData($this->owner(), $path);
    }

    private function slotComponentData(): PageComponentData|Optional
    {
        return $this->slotComponent() ?? Optional::create();
    }

    /**
     * The domain the page belongs to, by the second part of its Domain namespace; null for core.
     */
    private function owner(): string|null
    {
        $pieces = explode('\\', static::class);

        if ($pieces[0] === 'Domain') {
            return $pieces[1];
        }

        return null;
    }
}
