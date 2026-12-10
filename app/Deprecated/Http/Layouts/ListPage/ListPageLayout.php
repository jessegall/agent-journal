<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Layouts\ListPage;

use App\Deprecated\Http\Contracts\LiveValueMarker;
use App\Deprecated\Http\Dtos\ListSubject;
use App\Deprecated\Http\Layouts\ListPage\Resolvers\ListFiltersDataResolver;
use App\Deprecated\Http\Layouts\ListPage\Resolvers\ListFrameDataResolver;
use App\Deprecated\Http\Layouts\ListPage\Resolvers\ListResultsDataResolver;
use App\Deprecated\Http\Layouts\ListPage\Resolvers\ListSelectedKeyDataResolver;
use App\Deprecated\Http\ListPage\ItemQuery;
use App\Deprecated\Http\Pages\ChildPages\Contracts\ChildPageProvider;
use App\Deprecated\Http\Pages\ListPage\Contracts\ItemFilter;
use App\Deprecated\Http\Pages\ListPage\Contracts\ItemSearch;
use App\Deprecated\Http\Pages\ListPage\Contracts\ListFilter;
use App\Deprecated\Http\Pages\ListPage\Contracts\SearchProvider;
use App\Deprecated\Http\Pages\ListPage\Data\FormData;
use App\Deprecated\Http\Pages\ListPage\Data\ListFiltersData;
use App\Deprecated\Http\Pages\ListPage\Data\ListFrameData;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageItemData;
use App\Deprecated\Http\Pages\ListPage\Data\ListPageSearchData;
use App\Deprecated\Http\Pages\ListPage\Data\ListResultsData;
use App\Deprecated\Http\Pages\ListPage\Data\PageActionSetData;
use App\Deprecated\Http\Pages\ListPage\Data\PageComponentData;
use App\Deprecated\Http\Pages\ListPage\Data\PageLinkData;
use App\Deprecated\Http\Pages\ListPage\Data\PageNoticeData;
use App\Deprecated\Http\Pages\PageObject;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Inertia\LiveProp;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * A list page's page object. A page names its title, the query of its rows, how a row shows each model, its search
 * provider, its filter enum, its actions and its texts; the list page searches, filters and pages the query itself and
 * sends four props: the results, the frame around them, the filters and the selected key. Each is read only when the
 * request asks for it.
 *
 * @template TItem
 *
 * @deprecated
 */
abstract class ListPageLayout extends PageObject implements ChildPageProvider
{
    public const string PAGE_PARAMETER = 'page';

    private const string SEARCH_PARAMETER = 'q';

    private const string FILTER_PARAMETER = 'filter';

    #[Hidden, FromContainer(Request::class)]
    public Request $layoutRequest;

    #[Hidden, FromContainer(LiveValueMarker::class)]
    public LiveValueMarker $layoutLive;

    #[Computed]
    public ClosureLazy|LiveProp|ListResultsData $results {
        get => $this->results ??= $this->liveResults();
    }

    #[Computed]
    public ClosureLazy|ListFrameData $frame {
        get => $this->frame ??= Lazy::closure($this->frameValue(...));
    }

    #[Computed]
    public ClosureLazy|ListFiltersData $filters {
        get => $this->filters ??= Lazy::closure($this->filtersValue(...));
    }

    #[Computed]
    public ClosureLazy|string|null $selectedKey {
        get => $this->selectedKey ??= Lazy::closure($this->selectedKeyValue(...));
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
     * The results, read again when one of the list's subjects changes; a static list follows none and reads them only
     * when the request asks for them.
     */
    private function liveResults(): mixed
    {
        $results = ListResultsDataResolver::of($this);
        $events = array_map(static fn (ListSubject $subject): string => $subject->eventName(), $this->listSubjects());

        if ($events === []) {
            return Lazy::closure($results->resolve(...));
        }

        return $this->layoutLive->on($results->resolve(...), $events);
    }

    private function frameValue(): ListFrameData
    {
        return ListFrameDataResolver::of($this)->resolve();
    }

    private function filtersValue(): ListFiltersData
    {
        return ListFiltersDataResolver::of($this)->resolve();
    }

    private function selectedKeyValue(): string|null
    {
        return ListSelectedKeyDataResolver::of($this)->resolve();
    }

    /**
     * Every record that matches the list's search and filter, before it is paged.
     *
     * @return Builder<covariant Model>|ItemQuery<TItem>
     */
    final public function matchingQuery(): Builder|ItemQuery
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
    final public function isUnnarrowed(): bool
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

    /**
     * The rows of one page of the matching items, made together.
     *
     * @param  Collection<int, TItem>  $records
     * @return list<ListPageItemData>
     */
    final public function itemsFor(Collection $records): array
    {
        return $this->itemsOf($records);
    }

    final public function pageTitle(): string
    {
        return $this->title();
    }

    final public function pageActions(): PageActionSetData
    {
        return $this->actions();
    }

    /**
     * @return list<PageLinkData>
     */
    final public function pageViews(): array
    {
        return $this->views();
    }

    /**
     * @return list<FormData>
     */
    final public function pageForms(): array
    {
        return $this->creationForms();
    }

    final public function pageNote(): string|null
    {
        return $this->note();
    }

    final public function pageEmptyNotice(): PageNoticeData
    {
        return $this->emptyNotice();
    }

    final public function pageStartNotice(): PageNoticeData|Optional
    {
        return $this->startNotice();
    }

    final public function pageItemComponent(): PageComponentData|Optional
    {
        return $this->itemComponentData();
    }

    final public function pageSlotComponent(): PageComponentData|Optional
    {
        return $this->slotComponent();
    }

    /**
     * @return list<PageLinkData>
     */
    final public function pageFilterChoices(): array
    {
        return $this->filters();
    }

    final public function pageListHref(): string
    {
        return $this->listHref();
    }

    final public function pageSelectedKey(): string|null
    {
        return $this->selectedKey();
    }

    final public function pageSearch(): ListPageSearchData|Optional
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
    final public function listQuery(): array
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
