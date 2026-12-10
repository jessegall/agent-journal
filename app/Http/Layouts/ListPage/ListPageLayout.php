<?php

declare(strict_types=1);

namespace App\Http\Layouts\ListPage;

use App\Http\Contracts\LiveValueMarker;
use App\Http\Dtos\ListSubject;
use App\Http\ListPage\ItemQuery;
use App\Http\Pages\ChildPages\Contracts\ChildPageProvider;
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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Optional;

/**
 * A list page's page object. A page names its title, the query of its rows, how a row shows each model, its search
 * provider, its filter enum, its actions and its texts; the list page searches, filters and pages the query itself and
 * sends the whole configuration of the list page layout as its layout.
 *
 * @template TItem
 */
abstract class ListPageLayout extends PageObject implements ChildPageProvider
{
    private const int PAGE_SIZE = 50;

    private const string SEARCH_PARAMETER = 'q';

    private const string FILTER_PARAMETER = 'filter';

    private const string PAGE_PARAMETER = 'page';

    #[Hidden, FromContainer(Request::class)]
    public Request $layoutRequest;

    #[Hidden, FromContainer(LiveValueMarker::class)]
    public LiveValueMarker $layoutLive;

    #[Computed]
    public LiveProp|ListPageLayoutData $layout {
        get => $this->layout ??= $this->liveLayout();
    }

    /**
     * The page's title.
     */
    abstract protected function title(): string;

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
    abstract protected function itemsOf(Collection $items): array;

    /**
     * The notice the page shows while its list holds nothing.
     */
    abstract protected function emptyNotice(): PageNoticeData;

    /**
     * The queries the list shows, as the subjects whose change reads it again; an empty list is a static list.
     *
     * @return list<ListSubject>
     */
    abstract protected function listSubjects(): array;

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
        return PageActionSetData::none();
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
     * @return SearchProvider|ItemSearch<TItem>|null
     */
    protected function searchProvider(): SearchProvider|ItemSearch|null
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
    protected function itemComponent(): string|null
    {
        return null;
    }

    /**
     * The component drawn in the reader slot beside the list; left out for the start notice. A child page names it.
     */
    protected function slotComponent(): PageComponentData|Optional
    {
        return Optional::create();
    }

    /**
     * A row's address with the list's search and filter kept, so going back shows the same list.
     */
    protected function keepingListQuery(string $href): string
    {
        $kept = $this->listQuery();

        if (! $this->hasVisibleItems($kept)) {
            return $href;
        }

        $separator = str_contains($href, '?') ? '&' : '?';

        return $href.$separator.http_build_query($kept);
    }

    /**
     * The layout, read again when one of the list's subjects changes; a static list follows none.
     */
    private function liveLayout(): mixed
    {
        $events = array_map(static fn (ListSubject $subject): string => $subject->eventName(), $this->listSubjects());

        if ($events === []) {
            return $this->layoutOf();
        }

        return $this->layoutLive->on($this->layoutOf(...), $events);
    }

    private function layoutOf(): ListPageLayoutData
    {
        $matching = $this->matching();
        $total = (clone $matching)->count();
        $lastPage = max(1, (int) ceil($total / self::PAGE_SIZE));
        $requestedPage = max(1, $this->layoutRequest->integer(self::PAGE_PARAMETER, 1));
        $page = min($requestedPage, $lastPage);
        $pages = $this->pageOf($matching, $page, $total);
        $pages->appends($this->listQuery());
        /** @var Collection<int, TItem> $records */
        $records = $pages->getCollection();
        $items = $this->itemsOf($records);
        $pager = ListPagePagerData::fromPaginator($pages);

        return new ListPageLayoutData(
            title: $this->title(),
            total: $total,
            isBlank: $total === 0 && $this->isUnnarrowed(),
            items: $items,
            selectedKey: $this->selectedKey(),
            listHref: $this->listHref(),
            actions: $this->actions(),
            views: $this->views(),
            filters: $this->filters(),
            search: $this->search(),
            pager: $pager,
            note: $this->note(),
            empty: $this->emptyNotice(),
            start: $this->startNotice(),
            itemComponent: $this->itemComponentData(),
            slotComponent: $this->slotComponent(),
            forms: $this->creationForms(),
        );
    }

    /**
     * One page of the matching records: an item query pages what it holds, a database query reads only its page.
     *
     * @param  Builder<covariant Model>|ItemQuery<TItem>  $matching
     * @return LengthAwarePaginator<int, mixed>
     */
    private function pageOf(Builder|ItemQuery $matching, int $page, int $total): LengthAwarePaginator
    {
        if (! $this->isItemQuery($matching)) {
            return $matching->paginate(self::PAGE_SIZE, pageName: self::PAGE_PARAMETER, page: $page, total: $total);
        }

        $items = $matching->forPage($page, self::PAGE_SIZE)->get();

        $options = [
            'path' => $this->layoutRequest->url(),
            'pageName' => self::PAGE_PARAMETER,
        ];

        return new LengthAwarePaginator($items, $total, self::PAGE_SIZE, $page, $options);
    }

    /**
     * @return Builder<covariant Model>|ItemQuery<TItem>
     */
    private function matching(): Builder|ItemQuery
    {
        $query = $this->query();
        $words = $this->searchWords();
        $provider = $this->searchProvider();
        $filter = $this->selectedFilter();

        if ($this->hasSearchProviderAndWords($provider, $words)) {
            $this->searchIn($query, $provider, $words);
        }

        if ($filter !== null) {
            $filter->filter($query);
        }

        return $query;
    }

    /**
     * @param  Builder<covariant Model>|ItemQuery<TItem>  $query
     * @param  SearchProvider|ItemSearch<TItem>  $search
     */
    private function searchIn(Builder|ItemQuery $query, SearchProvider|ItemSearch $search, string $words): void
    {
        if ($this->usesItemSearch($query, $search)) {
            $query->where(fn (mixed $item): bool => $search->matches($item, $words));
        }

        if ($this->usesModelSearch($query, $search)) {
            $search->searchFor($query, $words);
        }
    }

    /**
     * The words the list is searched for now.
     */
    protected function searchWords(): string
    {
        return trim($this->layoutRequest->string(self::SEARCH_PARAMETER)->toString());
    }

    /**
     * Whether the list shows everything it holds: no words searched for and no filter chosen.
     */
    private function isUnnarrowed(): bool
    {
        $selected = $this->layoutRequest->string(self::FILTER_PARAMETER)->toString();

        return $this->searchWords() === '' && $selected === '';
    }

    /**
     * @return (ListFilter&BackedEnum)|(ItemFilter<TItem>&BackedEnum)|null
     */
    private function selectedFilter(): ListFilter|ItemFilter|null
    {
        $type = $this->filterType();

        if ($type === null) {
            return null;
        }

        $selected = $this->layoutRequest->string(self::FILTER_PARAMETER)->toString();

        return $type::tryFrom($selected) ?? $type::cases()[0];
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

        return new PageLinkData($filter->label(), $href, $filter === $this->selectedFilter());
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
        $kept = $this->layoutRequest->only([self::SEARCH_PARAMETER, self::FILTER_PARAMETER]);
        $query = array_filter([...$kept, ...$parameters], $this->isGiven(...));
        $separator = $query === [] ? '' : '?';

        return $this->layoutRequest->url().$separator.http_build_query($query);
    }

    /** @return array<string, mixed> */
    private function listQuery(): array
    {
        $input = $this->layoutRequest->only([self::SEARCH_PARAMETER, self::FILTER_PARAMETER]);

        return array_filter($input, $this->isGiven(...));
    }

    private function isGiven(mixed $value): bool
    {
        return $value !== null && $value !== '';
    }

    private function itemComponentData(): PageComponentData|Optional
    {
        $path = $this->itemComponent();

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

    /**
     * The domain the page belongs to, by the second part of its Domain namespace; null for core.
     */
    private function owner(): string|null
    {
        $pieces = explode('\\', static::class);

        if ($this->isDomainNamespace($pieces)) {
            return $pieces[1];
        }

        return null;
    }

    /**
     * @param  Builder<*>|ItemQuery<*>  $matching
     *
     * @phpstan-assert-if-true ItemQuery<*> $matching
     */
    private function isItemQuery(Builder|ItemQuery $matching): bool
    {
        return $matching instanceof ItemQuery;
    }

    /**
     * @param  array<array-key, mixed>  $kept
     *
     * @phpstan-assert-if-true !array{} $kept
     */
    private function hasVisibleItems(array $kept): bool
    {
        return $kept !== [];
    }

    /**
     * @param  \App\Http\Pages\ListPage\Contracts\ItemSearch<*>|\App\Http\Pages\ListPage\Contracts\SearchProvider|null  $provider
     *
     * @phpstan-assert-if-true !=null $provider
     * @phpstan-assert-if-true !='' $words
     */
    private function hasSearchProviderAndWords(
        ItemSearch|SearchProvider|null $provider,
        string $words,
    ): bool {
        return $provider !== null && $words !== '';
    }

    /**
     * @param  \App\Http\ListPage\ItemQuery<*>|\Illuminate\Database\Eloquent\Builder<*>  $query
     * @param  \App\Http\Pages\ListPage\Contracts\ItemSearch<*>|\App\Http\Pages\ListPage\Contracts\SearchProvider  $search
     *
     * @phpstan-assert-if-true =\App\Http\ListPage\ItemQuery<*> $query
     * @phpstan-assert-if-true =\App\Http\Pages\ListPage\Contracts\ItemSearch<*> $search
     */
    private function usesItemSearch(
        ItemQuery|Builder $query,
        ItemSearch|SearchProvider $search,
    ): bool {
        return $query instanceof ItemQuery && $search instanceof ItemSearch;
    }

    /**
     * @param  \App\Http\ListPage\ItemQuery<*>|\Illuminate\Database\Eloquent\Builder<*>  $query
     * @param  \App\Http\Pages\ListPage\Contracts\ItemSearch<*>|\App\Http\Pages\ListPage\Contracts\SearchProvider  $search
     *
     * @phpstan-assert-if-true =\Illuminate\Database\Eloquent\Builder<*> $query
     * @phpstan-assert-if-true =\App\Http\Pages\ListPage\Contracts\SearchProvider $search
     */
    private function usesModelSearch(
        ItemQuery|Builder $query,
        ItemSearch|SearchProvider $search,
    ): bool {
        return $query instanceof Builder && $search instanceof SearchProvider;
    }

    /** @param  array<array-key, mixed>  $pieces */
    private function isDomainNamespace(array $pieces): bool
    {
        return $pieces[0] === 'Domain';
    }
}
