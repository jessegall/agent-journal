<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\ReloadSignalReader;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\Scoped;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogDraftData;
use App\Http\Data\FolderListingData;
use App\Http\Data\FolderMatchesData;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListFrameData;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\ListResultsData;
use App\Http\Data\ListSearchData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageDialogData;
use App\Http\Data\PageLinkData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\PhoneTabsData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Filters\Contracts\ListFilter;
use App\Http\Layouts\Exceptions\ListItemMissing;
use App\Http\Layouts\Exceptions\WayLineMissing;
use App\Http\Layouts\Resolvers\DialogDraftResolver;
use App\Http\Layouts\Resolvers\FolderListingResolver;
use App\Http\Layouts\Resolvers\FolderMatchesResolver;
use App\Http\Menus\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\PageMenu;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\DialogDraftEvent;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\PageObject;
use App\Http\Requests\ListPageRequest;
use App\Http\Screens\Contracts\Screen;
use BackedEnum;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Inertia\LiveProp;
use Inertia\OptionalProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Lazy;
use Spatie\LaravelData\Optional;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

/**
 * The page object every list page extends: one page of the records its query returns, with their frame, filters and the
 * chosen item. Each is a top-level prop, worked out only when sent, so paging reloads only the results.
 *
 * @template TRecord of object
 */
abstract class ListPageLayout extends PageObject implements Screen
{
    /**
     * The page size.
     */
    protected const int PAGE_SIZE = 50;

    /**
     * The component.
     */
    private const string COMPONENT = 'list/Index';

    /**
     * The record reader path.
     */
    private const string RECORD_READER_PATH = 'components/reader/RecordReader';

    /**
     * The panel record reader path.
     */
    private const string PANEL_RECORD_READER_PATH = 'components/reader/PanelRecordReader';

    /**
     * The list page's address: its filter, search and page.
     */
    #[Hidden, FromContainer(ListPageRequest::class)]
    public ListPageRequest $layoutRequest;

    #[Hidden, FromContainer(DialogDraftResolver::class)]
    public DialogDraftResolver $dialogDrafts;

    #[Hidden, FromContainer(ContextMenuRegistry::class)]
    public ContextMenuRegistry $menuRegistry;

    #[Hidden, FromContainer(CurrentActor::class)]
    public CurrentActor $menuViewer;

    #[Hidden, FromContainer(LandingWayReader::class)]
    public LandingWayReader $landingWays;

    #[Hidden, FromContainer(ReloadSignalReader::class)]
    public ReloadSignalReader $reloadSignals;

    /**
     * The records the page gave when it was first read; none before.
     *
     * @var ListSource<TRecord>|null
     */
    private ListSource|null $fetchedQuery = null;

    /**
     * One page of the list's items, with its pager, read again after each event that changes the records.
     */
    #[Computed]
    public LiveProp|ClosureLazy|ListResultsData $results {
        get => $this->withEvents($this->readResults(...));
    }

    /**
     * What the page shows around its items: its title, its notices and the components it names; read again with the items,
     * as a new one may open a dialog of its own.
     */
    #[Computed]
    public LiveProp|ClosureLazy|ListFrameData $frame {
        get => $this->withEvents($this->buildFrame(...));
    }

    /**
     * What the page shows beside the list while none of its records is chosen, read again with the items; none for a page
     * whose items open elsewhere.
     *
     * @var LiveProp|ClosureLazy|ListLandingData|null
     */
    #[Computed]
    public LiveProp|ClosureLazy|ListLandingData|null $landing {
        get => $this->withEvents($this->readLanding(...));
    }

    /**
     * The list's filters and its address without one.
     */
    #[Computed]
    public ClosureLazy|ListFiltersData $filters {
        get => Lazy::closure($this->buildFilters(...));
    }

    /**
     * The folders in one folder of the machine, read only when a folder field of a form opens a folder.
     */
    #[DataResolver(FolderListingResolver::class)]
    public OptionalProp|FolderListingData $folderListing;

    /**
     * The folders whose names hold the words typed in a folder field's picker, read only when it searches.
     */
    #[DataResolver(FolderMatchesResolver::class)]
    public OptionalProp|FolderMatchesData $folderMatches;

    /**
     * The draft of a creation dialog the address names, which fills the dialog; reloaded as a draft changes.
     *
     * @var LiveProp|DialogDraftData|null
     */
    #[Computed]
    public LiveProp|DialogDraftData|null $dialogDraft {
        get => DataResolver::liveReadOf($this->dialogDrafts->resolve(...), [DialogDraftEvent::class]);
    }

    /**
     * An action that comes and goes with what happens, beside the page's own; none while there is nothing to do.
     *
     * @var LiveProp|PageActionData|null
     */
    #[Computed]
    public LiveProp|PageActionData|null $pendingAction {
        get => $this->readPendingAction();
    }

    /**
     * The name of the dialog the page opens with, one of its dialogs; none for a page that opens none.
     */
    #[Computed]
    public string|null $openedDialog {
        get => $this->shownDialog()->getOrElse(null);
    }

    /**
     * The key of the item shown beside the list; none on the list alone.
     */
    #[Computed]
    public string|null $selectedKey {
        get => $this->selectedRecordKey()->getOrElse(null);
    }

    /**
     * The one page file every list page is drawn by, unless a page draws more than its list and names its own.
     */
    #[Override]
    public function component(): string
    {
        return self::COMPONENT;
    }

    /**
     * The page's actions, then its views and its filters, as groups of its menu.
     */
    #[Override]
    public function menuGroups(): array
    {
        return $this->menuGroupsOf($this->actions(), $this->views());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function menuForms(): array
    {
        return $this->draftedForms();
    }

    /**
     * The page's title, above its list.
     */
    #[Override]
    abstract public function title(): string;

    /**
     * Every record the page lists, in its order.
     *
     * @return ListSource<TRecord>
     */
    abstract protected function query(): ListSource;

    /**
     * The event groups that change the list's items: those its records name, unless the page lists them its own way.
     *
     * @return list<class-string>
     */
    protected function resultReloadSignals(): array
    {
        return $this->listQuery()->reloadSignals($this->reloadSignals);
    }

    /**
     * How one record shows as an item of the list: as the record shows itself, unless the page lists it its own way.
     *
     * @param  TRecord  $record
     * @return ListPageItemData
     */
    protected function itemOf(object $record): ListPageItemData
    {
        if (! $record instanceof ListedRecord) {
            throw ListItemMissing::of($record::class);
        }

        return $record->toListItem();
    }

    /**
     * What the list says while it holds nothing, with its mark, title and line.
     */
    abstract protected function emptyNotice(): PageNoticeData;

    /**
     * The landing page beside the list while none of its records is chosen, also while it has none: the page's title,
     * its ways to add, those other domains add, and its sections; none for a page whose items open elsewhere.
     *
     * @return Option<ListLandingData>
     */
    protected function landing(): Option
    {
        $line = $this->landingLine()->getOrCall(Optional::create(...));

        $landing = ListLandingData::from([
            'title' => $this->title(),
            'line' => $line,
            'ways' => [
                ...$this->ways(),
                ...$this->landingWays->waysOf($this),
            ],
            'sections' => array_values(array_filter($this->landingSections(), self::hasLines(...))),
        ]);

        return new Some($landing);
    }

    /**
     * The ways to add a record, each a card on the landing page: the page's primary action unless the page names its own.
     *
     * @return list<WayData>
     */
    protected function ways(): array
    {
        $primary = $this->actions()->primary;

        if ($primary instanceof Optional) {
            return [];
        }

        $icon = $primary->icon ?? $this->emptyNotice()->icon;

        return [
            WayData::from([
                'icon' => $icon,
                'title' => $primary->label,
                'line' => $this->wayLine(),
                'action' => $primary,
            ]),
        ];
    }

    /**
     * The line under the title of the card for the page's primary action, on what it does; each page with a primary action writes its own.
     */
    protected function wayLine(): string
    {
        throw WayLineMissing::of(static::class);
    }

    /**
     * A line under the landing page's title, such as how many records wait in each state; none unless the page names it.
     *
     * @return Option<string>
     */
    protected function landingLine(): Option
    {
        return None::create();
    }

    /**
     * The sections of the landing page under its ways: what needs you, what runs now and what changed; a section without
     * lines is left out, and there are none unless the page names them.
     *
     * @return list<ReaderSectionData>
     */
    protected function landingSections(): array
    {
        return [];
    }

    /**
     * Whether the page's record takes the whole page, with a way back to the list in its place; a page whose content needs
     * the width, such as an editor, says so.
     */
    protected function isListHidden(): bool
    {
        return false;
    }

    /**
     * The enum of the list's filters; none for a list without filters.
     *
     * @return Option<class-string<ListFilter&BackedEnum>>
     */
    protected function filterType(): Option
    {
        return None::create();
    }

    /**
     * A line the list shows above its rows, such as how its rows are ordered; none unless the page declares it.
     *
     * @return Option<string>
     */
    protected function note(): Option
    {
        return None::create();
    }

    /**
     * Whether each filter shows how many of the list's records it holds; not unless the page says so.
     */
    protected function countsFilters(): bool
    {
        return false;
    }

    /**
     * The actions of the page's bar and of its empty state: the primary create action and any beside it; none unless
     * the page declares them.
     */
    protected function actions(): PageActionSetData
    {
        return PageActionSetData::none();
    }

    /**
     * The action that shows only while there is something to do with it; none unless the page declares one.
     *
     * @return Option<PageActionData>
     */
    protected function pendingAction(): Option
    {
        return None::create();
    }

    /**
     * The events, or groups of them, after which that action may come or go; none for a page without one.
     *
     * @return list<class-string>
     */
    protected function pendingActionReloadSignals(): array
    {
        return [];
    }

    /**
     * The other views of the same section the page switches between, such as the Agents and Accounts of the agents
     * section; none unless the page declares them.
     *
     * @return list<PageLinkData>
     */
    protected function views(): array
    {
        return [];
    }

    /**
     * The dialogs of new records the page's actions open, each by its name; none unless the page declares them.
     *
     * @return list<CreationFormData>
     */
    protected function creationForms(): array
    {
        return [];
    }

    /**
     * The dialogs the page's actions open that are more than a form, each with the component that draws it; none unless the
     * page declares them.
     *
     * @return list<PageDialogData>
     */
    protected function dialogs(): array
    {
        return [];
    }

    /**
     * The name of the dialog the page opens with, such as a step of a dialog that has an address of its own; none unless
     * the page names one of its dialogs.
     *
     * @return Option<string>
     */
    protected function shownDialog(): Option
    {
        return None::create();
    }

    /**
     * The address of the list without a record chosen.
     */
    abstract protected function listHref(): string;

    /**
     * The key of the record shown beside the list; none on the list alone.
     *
     * @return Option<string>
     */
    protected function selectedRecordKey(): Option
    {
        return None::create();
    }

    /**
     * The component the page names for the record beside the list; none for the list alone.
     *
     * @return Option<PageComponentData>
     */
    protected function slotComponent(): Option
    {
        return None::create();
    }

    /**
     * The library's record reader, for a page that sends its record as a reader prop.
     *
     * @return Option<PageComponentData>
     */
    final protected static function recordReader(): Option
    {
        return self::libraryComponent(self::RECORD_READER_PATH);
    }

    /**
     * The library's record reader with the page's panel beside it, for a page that sends a reader and a panel prop.
     *
     * @return Option<PageComponentData>
     */
    final protected static function panelRecordReader(): Option
    {
        return self::libraryComponent(self::PANEL_RECORD_READER_PATH);
    }

    /**
     * A component of the library, by its path from resources/js.
     *
     * @param  string  $path
     * @return Option<PageComponentData>
     */
    private static function libraryComponent(string $path): Option
    {
        $component = PageComponentData::from(['owner' => null, 'path' => $path]);

        return Some::create($component);
    }

    /**
     * The tabs the page shows on a phone, for a page whose slot is not a record of the list; none unless it names them.
     *
     * @return Option<PhoneTabsData>
     */
    protected function phoneTabs(): Option
    {
        return None::create();
    }

    /**
     * The component the page names above its items, such as an offer to go on with unsaved work; none for nothing.
     *
     * @return Option<PageComponentData>
     */
    protected function topComponent(): Option
    {
        return None::create();
    }

    /**
     * The page's own row component, for rows that draw more than a label and a line; none for the default row.
     *
     * @return Option<PageComponentData>
     */
    protected function itemComponent(): Option
    {
        return None::create();
    }

    /**
     * A component of the page's own owner, by its path from the owner's resources/js folder: the domain the page
     * belongs to, or core.
     *
     * @param  string  $path
     * @return Option<PageComponentData>
     */
    final protected static function relativeComponent(string $path): Option
    {
        $component = PageComponentData::ofPage(static::class, $path);

        return Some::create($component);
    }

    /**
     * Gives one page of the list's items with its pager.
     */
    private function readResults(): ListResultsData
    {
        $paginator = $this->listQuery()->paginate(self::PAGE_SIZE, $this->filter(...))->withQueryString();
        $listState = $this->listState();
        $listed = $this->itemsOf(array_values($paginator->items()));

        $items = array_map(
            static fn (ListPageItemData $item): ListPageItemData => $item->besideList($listState),
            $listed,
        );

        $pager = ListPagePagerData::fromPaginator($paginator);
        $total = $paginator->total();

        return ListResultsData::from([
            'items' => $items,
            'pager' => $pager,
            'total' => $total,
            'isBlank' => $this->isBlank($total),
        ]);
    }

    /**
     * Whether the list holds no records at all, with no search or filter narrowing it.
     */
    private function isBlank(int $total): bool
    {
        return $total === 0 && ! $this->isNarrowed();
    }

    /**
     * Whether a search or a filter other than the enum's first case narrows the list.
     */
    private function isNarrowed(): bool
    {
        $narrowingFilter = $this->chosenFilter()->filterNot(self::isFirstCase(...));

        return Option::fromValue($this->searchWords())->isDefined() || $narrowingFilter->isDefined();
    }

    /**
     * The items of one page of records; a page that reads something for all of them at once makes them together.
     *
     * @param  list<TRecord>  $records
     * @return list<ListPageItemData>
     */
    protected function itemsOf(array $records): array
    {
        return array_map($this->itemWithActionsOf(...), $records);
    }

    /**
     * The record's item, marked when the record offers actions of its own.
     *
     * @param  TRecord  $record
     * @return ListPageItemData
     */
    private function itemWithActionsOf(object $record): ListPageItemData
    {
        $item = $this->itemOf($record);

        if ($item->contextMenu === null) {
            return $item->withContextMenu(RecordMenu::markOf($record));
        }

        return $item;
    }

    /**
     * Narrows the listed records to the page's scopes, the searched words and the chosen filter.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function filter(Builder $query): void
    {
        $this->scoped($query);

        $this->applySearch($query);

        foreach ($this->chosenFilter() as $filter) {
            $filter->filter($query);
        }
    }

    /**
     * The query narrowed to the records this page is about, by the scopes it declares: every read of the listed records
     * beside the list, such as a count on the landing page, goes through it.
     *
     * @template TRecords of Builder<covariant Model>
     *
     * @param  TRecords  $query
     * @return TRecords
     */
    final protected function scoped(Builder $query): Builder
    {
        foreach ($this->scopes() as $scope) {
            $scope->applyTo($query, $this->layoutRequest);
        }

        return $query;
    }

    /**
     * The scopes the page and the pages it extends declare.
     *
     * @return list<Scoped>
     */
    private function scopes(): array
    {
        $scopes = [];
        $page = Some::create(Reflector::of(static::class));

        while ($page->isDefined()) {
            array_push($scopes, ...$page->get()->attributes(Scoped::class));

            $page = $page->get()->parent();
        }

        return $scopes;
    }

    /**
     * The menu's groups from the page's actions and views, with its filters.
     *
     * @param  PageActionSetData  $actions
     * @param  list<PageLinkData>  $views
     * @return list<MenuGroupData>
     */
    private function menuGroupsOf(PageActionSetData $actions, array $views): array
    {
        $viewActions = array_map(self::actionOf(...), $views);
        $filters = array_map(self::actionOf(...), $this->filterChoices());

        return [
            ...$this->layoutMenuGroups(),
            ...$actions->menuGroups(),
            MenuGroupData::ofActions('views', $viewActions),
            MenuGroupData::ofActions('filters', $filters),
        ];
    }

    /**
     * The menu groups a kind of list page puts first, such as a gallery's grid and list; none for a plain list.
     *
     * @return list<MenuGroupData>
     */
    protected function layoutMenuGroups(): array
    {
        return [];
    }

    /**
     * The page's forms, each with the address an agent drafts it at.
     *
     * @return list<CreationFormData>
     */
    private function draftedForms(): array
    {
        $address = $this->dialogDrafts->address();
        $draftingOff = $this->dialogDrafts->offReason();

        return array_map(
            static fn (CreationFormData $form): CreationFormData => $form->draftedAt($address, $draftingOff),
            $this->creationForms(),
        );
    }

    /**
     * Whether the landing page's section holds any line, as one without is left out.
     */
    private static function hasLines(ReaderSectionData $section): bool
    {
        return $section->hasLines();
    }

    /**
     * Gives the landing page of the list, or nothing for a page without one.
     */
    private function readLanding(): ListLandingData|null
    {
        return $this->landing()->getOrElse(null);
    }

    /**
     * Gives the frame of the list: its title, notices and slot.
     */
    private function buildFrame(): ListFrameData
    {
        $slotComponent = $this->slotComponent()->getOrCall(Optional::create(...));
        $topComponent = $this->topComponent()->getOrCall(Optional::create(...));
        $itemComponent = $this->itemComponent()->getOrCall(Optional::create(...));
        $forms = $this->draftedForms();
        $actions = $this->actions();
        $views = $this->views();
        $menuGroups = $this->menuGroupsOf($actions, $views);
        $pageMenu = PageMenu::from($menuGroups, $forms, $this->listHref());

        return ListFrameData::builder()
            ->title($this->title())
            ->actions($actions)
            ->views($views)
            ->note($this->note()->getOrElse(null))
            ->empty($this->emptyNotice())
            ->itemComponent($itemComponent)
            ->slotComponent($slotComponent)
            ->topComponent($topComponent)
            ->phoneTabs($this->phoneTabs()->getOrElse(Optional::create()))
            ->forms($forms)
            ->dialogs($this->dialogs())
            ->isListHidden($this->isListHidden())
            ->menu($this->withMenuExtensions($pageMenu))
            ->build();
    }

    /**
     * The page's menu with what the enabled domains add to page menus.
     */
    private function withMenuExtensions(MenuData $menu): MenuData
    {
        $request = MenuRequest::of(PageMenu::KEY, $menu->subject, $this->menuViewer->actor());

        return $this->menuRegistry->withExtensions($menu, $request);
    }

    /**
     * Gives the list's filters: none chosen, and its address.
     */
    private function buildFilters(): ListFiltersData
    {
        $listState = $this->listState();
        $listHref = rtrim("{$this->listHref()}?{$listState}", '?');
        $choices = $this->filterChoices();
        $search = $this->listSearch();

        return ListFiltersData::from(['listHref' => $listHref, 'choices' => $choices, 'search' => $search]);
    }

    /**
     * The list's search, when its model finds its rows by words.
     *
     * @return Option<ListSearchData>
     */
    private function listSearch(): Option
    {
        if (! $this->isSearchable()) {
            return None::create();
        }

        $href = $this->layoutRequest->fullUrlWithoutQuery([ListPageRequest::SEARCH, ListPageRequest::PAGE]);

        $search = ListSearchData::from([
            'label' => __('core.list.list_search.label', ['lower_title' => $this->lowerTitle()]),
            'words' => $this->searchWords(),
            'noMatch' => __('core.list.list_search.no_match', ['lower_title' => $this->lowerTitle()]),
            'clearLabel' => __('core.list.list_search.clear_label'),
            'parameter' => ListPageRequest::SEARCH,
            'href' => $href, ]);

        return new Some($search);
    }

    /**
     * One link per filter of the page, the chosen one marked current; none for a page without filters.
     *
     * @return list<PageLinkData>
     */
    private function filterChoices(): array
    {
        $filters = $this->filterType()->map(self::casesOf(...))->getOrElse([]);

        return array_map($this->choiceOf(...), $filters);
    }

    /**
     * Every filter of a filter enum.
     *
     * @param  class-string<ListFilter&BackedEnum>  $type
     * @return list<ListFilter&BackedEnum>
     */
    private static function casesOf(string $type): array
    {
        return $type::cases();
    }

    /**
     * The action that follows a link of the page, for its menu.
     */
    private static function actionOf(PageLinkData $link): PageActionData
    {
        return PageActionData::visit($link->label, $link->href);
    }

    /**
     * The link that shows the list with one filter chosen, from its first page.
     */
    private function choiceOf(ListFilter&BackedEnum $filter): PageLinkData
    {
        $filterValue = self::isFirstCase($filter) ? null : $filter->value;

        $href = $this->layoutRequest->fullUrlWithQuery([
            ListPageRequest::FILTER => $filterValue,
            ListPageRequest::PAGE => null,
        ]);

        $isCurrent = $this->chosenFilter()->getOrElse(null) === $filter;

        $choice = PageLinkData::of($filter->label(), $href, $isCurrent);

        if (! $this->countsFilters()) {
            return $choice;
        }

        return $choice->withCount($this->listQuery()->count($filter->filter(...)));
    }

    /**
     * The filter, search and page the list shows now, as the query of an address; empty for the list as it starts.
     */
    private function listState(): string
    {
        return http_build_query($this->layoutRequest->listValues());
    }

    /**
     * The filter the request chose, or the one shown when none is chosen; none for a page without filters.
     *
     * @return Option<ListFilter&BackedEnum>
     */
    protected function chosenFilter(): Option
    {
        return $this->filterType()->map($this->filterIn(...));
    }

    /**
     * The filter of the enum the request chose, or its first case when none or no known one is chosen.
     *
     * @template TFilter of ListFilter&BackedEnum
     *
     * @param  class-string<TFilter>  $type
     * @return TFilter
     */
    final protected function filterIn(string $type): ListFilter&BackedEnum
    {
        return $this->layoutRequest->filterValue()
            ->flatMap(static fn (string $value): Option => Option::fromValue($type::tryFrom($value)))
            ->getOrElse($type::cases()[0]);
    }

    /**
     * Whether the filter is its enum's first case, the one shown while none is chosen, which leaves the list's address.
     */
    private static function isFirstCase(ListFilter&BackedEnum $filter): bool
    {
        return $filter::cases()[0] === $filter;
    }

    /**
     * Narrows the query to the records that hold the searched words, when the list can be searched.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function applySearch(Builder $query): void
    {
        $words = $this->searchWords();

        if ($this->isSearched($words)) {
            $query->scopes([$this->searchScope() => [$words]]);
        }
    }

    /**
     * The scope of the listed model that keeps the records holding the searched words; a page that searches more than the
     * model's own words names its own.
     */
    protected function searchScope(): string
    {
        return 'containingWords';
    }

    /**
     * Whether it is searched.
     */
    private function isSearched(string $words): bool
    {
        return $this->isSearchable() && Option::fromValue($words)->isDefined();
    }

    /**
     * Whether the list can be searched by words; a page whose records come from another domain's paged read says so
     * itself, so asking costs no read.
     */
    protected function isSearchable(): bool
    {
        return $this->listQuery()->isSearchable();
    }

    /**
     * The page's records, read from the page once for all that the page sends.
     *
     * @return ListSource<TRecord>
     */
    private function listQuery(): ListSource
    {
        return $this->fetchedQuery ??= $this->query();
    }

    /**
     * The words searched for; empty while nothing is searched.
     */
    protected function searchWords(): string
    {
        return $this->layoutRequest->searchWords();
    }

    /**
     * The page's title as it reads inside a sentence.
     */
    private function lowerTitle(): string
    {
        return mb_strtolower($this->title());
    }

    /**
     * What the read gives, read again after each event that changes the list's items; read with the page alone when the list
     * has no such events.
     */
    private function withEvents(Closure $read): LiveProp|ClosureLazy
    {
        $events = $this->resultReloadSignals();

        if ($events === []) {
            return Lazy::closure($read);
        }

        return DataResolver::liveReadOf($read, $events);
    }

    /**
     * The pending action, read again after each of its events; nothing for a page without such events.
     */
    private function readPendingAction(): LiveProp|null
    {
        $events = $this->pendingActionReloadSignals();

        if ($events === []) {
            return null;
        }

        return DataResolver::liveReadOf(fn (): PageActionData|null => $this->pendingAction()->getOrElse(null), $events);
    }
}
