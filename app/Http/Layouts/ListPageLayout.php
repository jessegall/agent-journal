<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\Events\RecordShareEvent;
use App\Engine\Reflection\Reflector;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Attributes\Scoped;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogDraftData;
use App\Http\Data\ListDetailData;
use App\Http\Data\ListFilterGroupData;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListFrameData;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListOwnerFilterData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\ListResultsData;
use App\Http\Data\ListSearchData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageLinkData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\PhoneTabsData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\OwnerFilter;
use App\Http\Filters\AddedFilterReader;
use App\Http\Filters\Contracts\ListFilter;
use App\Http\Filters\ListFilterGroup;
use App\Http\Layouts\Exceptions\ListItemMissing;
use App\Http\Layouts\Exceptions\WayLineMissing;
use App\Http\Layouts\Resolvers\DialogDraftResolver;
use App\Http\Menus\Contracts\ContextMenuRegistry;
use App\Http\Menus\Data\MenuData;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\MenuRequest;
use App\Http\Menus\PageMenu;
use App\Http\Menus\RecordMenu;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\Contracts\ListedStatus;
use App\Http\Pages\PageObject;
use App\Http\Screens\Contracts\Screen;
use App\Http\Support\GroupedListReader;
use App\Http\Support\ListPageAddress;
use App\Http\Support\OwnerFilterReader;
use App\Http\Support\OwnerLandingReader;
use App\Http\Support\StatusSectionReader;
use BackedEnum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Inertia\LiveProp;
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
    protected const int PAGE_SIZE = 50;

    private const string COMPONENT = 'list/Index';

    private const string RECORD_READER_PATH = 'components/reader/RecordReader';

    private const string PANEL_RECORD_READER_PATH = 'components/reader/PanelRecordReader';

    /**
     * The list page's address: its filter, search and page.
     */
    #[Hidden, FromContainer(ListPageAddress::class)]
    public ListPageAddress $address;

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

    #[Hidden, FromContainer(GroupedListReader::class)]
    public GroupedListReader $groupedLists;

    #[Hidden, FromContainer(OwnerFilterReader::class)]
    public OwnerFilterReader $ownerFilters;

    #[Hidden, FromContainer(OwnerLandingReader::class)]
    public OwnerLandingReader $ownerLandings;

    #[Hidden, FromContainer(AddedFilterReader::class)]
    public AddedFilterReader $addedFilters;

    /**
     * The records the page gave when it was first read; none before.
     *
     * @var ListSource<TRecord>
     */
    private ListSource $fetchedQuery;

    /**
     * What the list is narrowed by, as the page first gave it; none before.
     *
     * @var list<ListFilterGroup>
     */
    private array $fetchedFilterGroups;

    /**
     * The chats the list can be narrowed to, as first read; none before.
     *
     * @var Option<OwnerFilter>
     */
    private Option $fetchedOwnerFilter;

    /**
     * The links of each group by its name, as first counted; none before.
     *
     * @var array<string, list<PageLinkData>>
     */
    private array $fetchedChoices;

    /**
     * The scopes the page declares, as first read; none before.
     *
     * @var list<Scoped>
     */
    private array $fetchedScopes;

    /**
     * The value of each scope that narrowed a read, by the position of the scope, so it is worked out once.
     *
     * @var array<int, mixed>
     */
    private array $scopeValues = [];

    /**
     * One page of the list's items, with its pager, read again after each event that changes the records.
     */
    #[Computed]
    public LiveProp|ClosureLazy|ListResultsData $results {
        get => DataResolver::liveReadWithLateEvents($this->readResults(...), $this->resultReloadEvents(...));
    }

    /**
     * What the page shows around its items: its title, its notices and the components it names; read again only for a page
     * that says which events change it.
     */
    #[Computed]
    public LiveProp|ClosureLazy|ListFrameData $frame {
        get => DataResolver::liveReadWithLateSignals($this->buildFrame(...), $this->frameReloadSignals(...));
    }

    /**
     * What the page shows beside the list while none of its records is chosen, read again with the items; none, and never
     * read again, for a page whose items open elsewhere or that shows one of them.
     *
     * @var LiveProp|ClosureLazy|Option<ListLandingData>
     */
    #[Computed, DiffersPerPage]
    public LiveProp|ClosureLazy|Option $landing {
        get => DataResolver::liveReadWithLateSignals($this->shownLanding(...), $this->shownLandingSignals(...));
    }

    /**
     * The list's filters and its address without one.
     */
    #[Computed]
    public ClosureLazy|ListFiltersData $filters {
        get => Lazy::closure($this->buildFilters(...));
    }

    /**
     * The draft of a creation dialog the address names, which fills the dialog; read again as a draft changes, while the
     * address names one.
     *
     * @var LiveProp|Option<DialogDraftData>
     */
    #[Computed]
    public LiveProp|Option $dialogDraft {
        get => DataResolver::liveReadWithLateSignals($this->dialogDrafts->resolve(...), $this->dialogDrafts->reloadSignals(...));
    }

    /**
     * An action that comes and goes with what happens, beside the page's own; none while there is nothing to do.
     *
     * @var LiveProp|ClosureLazy|Option<PageActionData>
     */
    #[Computed]
    public LiveProp|ClosureLazy|Option $pendingAction {
        get => $this->readPendingAction();
    }

    /**
     * What the page shows beside its list; none for the list alone.
     *
     * @var ClosureLazy|Option<ListDetailData>
     */
    #[Computed]
    public ClosureLazy|Option $detail {
        get => DataResolver::lazyReadOf($this->detailOf(...));
    }

    /**
     * The key of the item shown beside the list; none on the list alone.
     *
     * @var ClosureLazy|Option<string>
     */
    #[Computed]
    public ClosureLazy|Option $selectedKey {
        get => DataResolver::lazyReadOf(fn (): Option => $this->selectedRecordKey());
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
        return $this->menuGroupsOf($this->actions());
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
     * The event groups that change the list's items: those its records name, and for records that belong to somebody the
     * one of their shares, unless the page lists them its own way.
     *
     * @return list<class-string>
     */
    protected function resultReloadSignals(): array
    {
        $query = $this->listQuery();
        $sharing = $query->ownerColumn()->isDefined() ? [RecordShareEvent::class] : [];

        return [...$query->reloadSignals($this->reloadSignals), ...$sharing];
    }

    /**
     * The broadcasts that reload the items after their displayed records change.
     *
     * @return list<string>
     */
    protected function resultReloadEvents(): array
    {
        return array_map(DataResolver::broadcastNameOf(...), $this->resultReloadSignals());
    }

    /**
     * The event groups that change what stands around the list, such as a note that counts its records; none for most pages,
     * whose title, actions and notices are the same whatever the list holds.
     *
     * @return list<class-string>
     */
    protected function frameReloadSignals(): array
    {
        return [];
    }

    /**
     * The event groups that change the landing page: those of the list, unless the page names fewer.
     *
     * @return list<class-string>
     */
    protected function landingReloadSignals(): array
    {
        return $this->resultReloadSignals();
    }

    /**
     * Those event groups; none while something of its own stands beside the list, as the landing page is not seen then.
     *
     * @return list<class-string>
     */
    private function shownLandingSignals(): array
    {
        if ($this->slotComponent()->isDefined()) {
            return [];
        }

        return $this->landingReloadSignals();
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
     * The status by whose groups the page's items stand in sections, as in the panel beside a chat; none for a page that
     * is one list or makes its sections itself.
     *
     * @return Option<class-string<ListedStatus>>
     */
    protected function statusType(): Option
    {
        return None::create();
    }

    /**
     * The sections the page's items stand in, in their order, each with how many of the total it holds: the groups of
     * their status, and none for a page that is one list. A page that names its own orders its query by section first.
     *
     * @param  int  $total  how many records the list holds on all pages together
     * @return list<ListSectionData>
     */
    protected function sections(int $total): array
    {
        return $this->statusSections()->map($this->countedSectionsOf(...))->getOrElse([]);
    }

    /**
     * The section the record stands in; none for a page that is one list.
     *
     * @param  TRecord  $record
     * @return Option<BackedEnum>
     */
    protected function sectionOf(object $record): Option
    {
        if (! $record instanceof Model) {
            return None::create();
        }

        return $this->statusSections()->map(
            static fn (StatusSectionReader $sections): BackedEnum => $sections->sectionOf($record),
        );
    }

    /**
     * The sections by the status of the records; none for a page that names no status.
     *
     * @return Option<StatusSectionReader>
     */
    private function statusSections(): Option
    {
        return $this->statusType()
            ->map(static fn (string $type): StatusSectionReader => new StatusSectionReader($type));
    }

    /**
     * The sections with how many records the chosen filters leave in each.
     *
     * @param  StatusSectionReader  $sections
     * @return list<ListSectionData>
     */
    private function countedSectionsOf(StatusSectionReader $sections): array
    {
        return $sections->sectionsOf($this->listQuery()->tallies([StatusSectionReader::COLUMN], $this->filter(...)));
    }

    /**
     * The item in the section its record stands in; as it is on a page that is one list.
     *
     * @param  ListPageItemData  $item
     * @param  TRecord  $record
     * @return ListPageItemData
     */
    private function inItsSection(ListPageItemData $item, object $record): ListPageItemData
    {
        return $this->sectionOf($record)->map($item->inSection(...))->getOrElse($item);
    }

    /**
     * Whether the section holds any item, as one without is left out.
     */
    private static function holdsItems(ListSectionData $section): bool
    {
        return $section->hasItems();
    }

    /**
     * What the list says while it holds nothing, with its mark, title and line.
     */
    abstract protected function emptyNotice(): PageNoticeData;

    /**
     * The landing page; none while something of its own stands beside the list, as the landing page is not seen then.
     *
     * @return Option<ListLandingData>
     */
    private function shownLanding(): Option
    {
        if ($this->slotComponent()->isDefined()) {
            return new None();
        }

        return $this->landing();
    }

    /**
     * The landing page beside the list while none of its records is chosen, also while it has none: its line, its
     * ways to add, those other domains add, and its sections; none for a page whose items open elsewhere.
     *
     * @return Option<ListLandingData>
     */
    protected function landing(): Option
    {
        $chosenLine = $this->chosenOwners()->map($this->chosenLine(...));
        $line = $chosenLine->orElse($this->landingLine())->getOrCall(Optional::create(...));

        $landing = ListLandingData::from([
            'line' => $line,
            'ways' => [...$this->ways(), ...$this->draftWay(), ...$this->landingWays->waysOf($this)],
            'sections' => array_values(array_filter($this->landingSections(), self::hasLines(...))),
        ]);

        return new Some($landing);
    }

    /**
     * How many records stand in the chosen chat, and how many are shared with its agent.
     */
    private function chosenLine(ChosenOwnerGroup $chosen): string
    {
        $column = $this->listQuery()->ownerColumn()->get();

        return $this->ownerLandings->lineOfChosen($chosen, $this->listQuery(), $column, $this->filter(...));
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

        $icon = $primary->icon->getOrElse($this->emptyNotice()->icon);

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
     * A line under the landing page's title, such as how many records wait in each state: how many records stand in how
     * many chats unless the page names its own, and none for records that belong to nobody.
     *
     * @return Option<string>
     */
    protected function landingLine(): Option
    {
        return $this->ownerFilter()
            ->filter(static fn (OwnerFilter $filter): bool => $filter->choices !== [])
            ->map(fn (OwnerFilter $filter): string => implode(' · ', [
                $this->countWords($filter->total()),
                trans_choice('core.list.owner_landing.chats', $filter->chatCount()),
            ]));
    }

    /**
     * How many records there are, in words such as 3 documents; a page of records that belong to somebody writes its own.
     */
    protected function countWords(int $count): string
    {
        return "{$count} {$this->lowerTitle()}";
    }

    /**
     * The sections of the landing page under its ways: what needs you, what runs now and what changed; a section without
     * lines is left out. Of records that belong to somebody it shows those changed last, unless the page names its own.
     *
     * @return list<ReaderSectionData>
     */
    protected function landingSections(): array
    {
        return $this->listQuery()->ownerColumn()
            ->map(fn (string $column): array => [
                $this->ownerLandings->lastChanged($this->listQuery(), $column, $this->filter(...), $this->itemsOf(...)),
            ])
            ->getOrElse([]);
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
     * What else the list is narrowed by beside its filter, such as who has a task; none for most lists.
     *
     * @return list<ListFilterGroup>
     */
    protected function filterGroups(): array
    {
        return [];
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
     * The way to the other views of the same section, such as from the skills to the scripts; none unless the page has
     * them.
     *
     * @return list<PageActionData>
     */
    protected function views(): array
    {
        return [];
    }

    /**
     * The dialogs of new records the page's actions open; none unless the page declares them.
     *
     * @return list<CreationFormData>
     */
    protected function creationForms(): array
    {
        return [];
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
        $component = PageComponentData::from(['path' => $path]);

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
     * The records the head of the list counts, on a page where one row stands for several; none counts the rows.
     *
     * @return Option<ListSource<TRecord>>
     */
    protected function countedRecords(): Option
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
     * Gives the list's items: all in groups by whose they are when they belong to somebody, and otherwise one page.
     */
    private function readResults(): ListResultsData
    {
        if (! $this->isGroupedByOwner()) {
            return $this->readPage();
        }

        return $this->listQuery()->ownerColumn()
            ->map($this->readGroups(...))
            ->getOrCall($this->readPage(...));
    }

    /**
     * Whether records that belong to somebody stand in groups by whose they are, as on most pages; a page in one order
     * of its own says no.
     */
    protected function isGroupedByOwner(): bool
    {
        return true;
    }

    /**
     * Gives the list's items in groups by whose they are.
     *
     * @param  literal-string  $ownerColumn
     * @return ListResultsData
     */
    private function readGroups(string $ownerColumn): ListResultsData
    {
        $list = $this->groupedLists->read(
            $this->listQuery(),
            $ownerColumn,
            $this->filter(...),
            $this->statusSections(),
            $this->chosenOwners(),
        );

        $items = $list->itemsInGroups($this->itemsOf($list->records()));

        return ListResultsData::from([
            'items' => $this->besideList($items),
            'pager' => ListPagePagerData::ofOnePage(),
            'total' => $list->total,
            'isBlank' => $this->isBlank($list->total),
            'sections' => array_values(array_filter($list->sections, self::holdsItems(...))),
            'groups' => $list->groups,
            'found' => Option::fromValue($this->searchWords())->map($list->foundWords(...)),
        ]);
    }

    /**
     * The items, each opening its record beside the list as it is now.
     *
     * @param  list<ListPageItemData>  $items
     * @return list<ListPageItemData>
     */
    private function besideList(array $items): array
    {
        $listState = $this->listState();

        return array_map(static fn (ListPageItemData $item): ListPageItemData => $item->besideList($listState), $items);
    }

    /**
     * Gives one page of the list's items with its pager.
     */
    private function readPage(): ListResultsData
    {
        $paginator = $this->listQuery()->paginate(self::PAGE_SIZE, $this->arrange(...))->withQueryString();
        $records = array_values($paginator->items());
        $listed = array_map($this->inItsSection(...), $this->itemsOf($records), $records);

        $onTop = $paginator->onFirstPage() ? $this->itemsOnTop() : [];

        $pager = ListPagePagerData::fromPaginator($paginator);
        $total = $paginator->total();
        $sections = array_values(array_filter($this->sections($total), self::holdsItems(...)));

        return ListResultsData::from([
            'items' => $this->besideList([...$onTop, ...$listed]),
            'pager' => $pager,
            'total' => $this->countedRecords()->flatMap($this->countIn(...))->getOrElse($total),
            'isBlank' => $onTop === [] && $this->isBlank($total),
            'sections' => $sections,
        ]);
    }

    /**
     * How many records of the source the search and the filter leave.
     *
     * @param  ListSource<TRecord>  $source
     * @return Option<int>
     */
    private function countIn(ListSource $source): Option
    {
        return $source->count($this->arrange(...));
    }

    /**
     * Whether the list holds no records at all, with no search or filter narrowing it.
     */
    private function isBlank(int $total): bool
    {
        return $total === 0 && ! $this->isNarrowed();
    }

    /**
     * Whether a search or another choice than the first of a group narrows the list.
     */
    private function isNarrowed(): bool
    {
        return Option::fromValue($this->searchWords())->isDefined()
            || $this->hasChosenFilter()
            || $this->chosenOwners()->isDefined();
    }

    /**
     * Whether another choice than the first of a group is chosen.
     */
    private function hasChosenFilter(): bool
    {
        return array_any(
            $this->readFilterGroups(),
            fn (ListFilterGroup $group): bool => $group->chosenIn($this->address) !== $group->firstValue(),
        );
    }

    /**
     * Items of another sort that stand above the records of the first page, such as drafts, and count in no total; none
     * unless the page has them.
     *
     * @return list<ListPageItemData>
     */
    protected function itemsOnTop(): array
    {
        return [];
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

        if ($item->contextMenu->isEmpty()) {
            return RecordMenu::referenceOf($record)->map($item->withContextMenu(...))->getOrElse($item);
        }

        return $item;
    }

    /**
     * Narrows the listed records and puts them in the order of their sections.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function arrange(Builder $query): void
    {
        $this->filter($query);

        foreach ($this->statusSections() as $sections) {
            $sections->sort($query);
        }
    }

    /**
     * Narrows the listed records to the page's scopes, the searched words and what is chosen in each group.
     *
     * @param  Builder<covariant Model>  $query
     */
    private function filter(Builder $query): void
    {
        $this->scoped($query);

        $this->applySearch($query);

        foreach ($this->readFilterGroups() as $group) {
            ($group->narrow)($query, $group->chosenIn($this->address));
        }

        foreach ($this->chosenOwners() as $chosen) {
            $chosen->filter($query, $this->listQuery()->ownerColumn()->get());
        }
    }

    /**
     * The chats and the other groups the list can be narrowed to, read once; none for records that belong to nobody.
     *
     * @return Option<OwnerFilter>
     */
    private function ownerFilter(): Option
    {
        return $this->fetchedOwnerFilter ??= $this->listQuery()->ownerColumn()->map(
            fn (string $column): OwnerFilter => $this->ownerFilters->read(
                $this->listQuery(),
                $column,
                $this->scoped(...),
                $this->address->groupValue(ListPageAddress::CHAT),
            ),
        );
    }

    /**
     * The chat, or the other group, the address narrows the list to; none for the records of all of them.
     *
     * @return Option<ChosenOwnerGroup>
     */
    final protected function chosenOwners(): Option
    {
        return Option::fromValue($this->address->groupValue(ListPageAddress::CHAT))
            ->flatMap(fn (): Option => $this->ownerFilter())
            ->flatMap(static fn (OwnerFilter $filter): Option => $filter->chosen);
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
        foreach ($this->fetchedScopes ??= $this->scopes() as $position => $scope) {
            if ($scope->narrows($query)) {
                $scope->applyTo($query, $this->scopeValues[$position] ??= $scope->valueIn($this->address->request));
            }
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
        return Reflector::of(static::class)->inheritedAttributes(Scoped::class);
    }

    /**
     * The menu's groups from the page's actions, its views and its filters.
     *
     * @param  PageActionSetData  $actions
     * @return list<MenuGroupData>
     */
    private function menuGroupsOf(PageActionSetData $actions): array
    {
        $filters = array_map(self::actionOf(...), $this->readChoices()[ListPageAddress::FILTER] ?? []);

        return [
            ...$this->layoutMenuGroups(),
            ...$actions->menuGroups(),
            MenuGroupData::ofActions('views', $this->views()),
            MenuGroupData::ofActions('filters', $filters),
        ];
    }

    /**
     * The menu groups a kind of list page puts first, such as the grid and the list of the files; none for a plain list.
     *
     * @return list<MenuGroupData>
     */
    protected function layoutMenuGroups(): array
    {
        return [];
    }

    /**
     * The card that has an agent draft the dialog of the page's primary action; none for an action that is not drafted or
     * while no domain drafts.
     *
     * @return Option<WayData>
     */
    private function draftWay(): Option
    {
        $primary = $this->actions()->primary;

        if ($primary instanceof Optional || ! $primary->isDrafted) {
            return new None();
        }

        return $primary->dialog->flatMap($this->dialogDrafts->wayTo(...));
    }

    /**
     * The page's forms, each with the address an agent drafts it at.
     *
     * @return list<CreationFormData>
     */
    private function draftedForms(): array
    {
        $address = $this->dialogDrafts->address();

        return array_map(
            static fn (CreationFormData $form): CreationFormData => $form->draftedAt($address),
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
     * The component the page names for beside its list, with whether it leaves room for the list.
     *
     * @return Option<ListDetailData>
     */
    private function detailOf(): Option
    {
        return $this->slotComponent()->map(
            fn (PageComponentData $component): ListDetailData => ListDetailData::from([
                'component' => $component,
                'isListHidden' => $this->isListHidden(),
            ]),
        );
    }

    /**
     * Gives the frame of the list: its title and its notices.
     */
    private function buildFrame(): ListFrameData
    {
        $topComponent = $this->topComponent()->getOrCall(Optional::create(...));
        $itemComponent = $this->itemComponent()->getOrCall(Optional::create(...));
        $forms = $this->draftedForms();
        $actions = $this->actions();
        $menuGroups = $this->menuGroupsOf($actions);
        // The page gives its menu the forms of the frame, so they are sent once.
        $pageMenu = PageMenu::from($menuGroups, [], $this->listHref());

        return ListFrameData::builder()
            ->title($this->title())
            ->actions($actions)
            ->note($this->note())
            ->empty($this->emptyNotice())
            ->itemComponent($itemComponent)
            ->topComponent($topComponent)
            ->phoneTabs($this->phoneTabs()->getOrElse(Optional::create()))
            ->forms($forms)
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
        $listHref = rtrim("{$this->listHref()}?{$this->listState()}", '?');
        $choices = $this->readChoices();
        $groups = [];

        foreach ($this->readFilterGroups() as $group) {
            if ($group->name !== ListPageAddress::FILTER) {
                $groups[] = ListFilterGroupData::from([
                    'title' => $group->title,
                    'choices' => $choices[$group->name],
                    'searchHint' => $group->searchField()->getOrCall(Optional::create(...)),
                ]);
            }
        }

        $unfiltered = [ListPageAddress::PAGE, ListPageAddress::CHAT, ...$this->filterGroupNames()];
        $clearHref = $this->address->linkWith(array_fill_keys($unfiltered, null));
        $noneHere = $this->noneHereNotice(array_values($choices));
        $owners = $this->ownerFilter()->map($this->ownerFilterData(...));

        return ListFiltersData::ofChoices(
            $listHref,
            $choices[ListPageAddress::FILTER] ?? [],
            $this->listSearch(),
            $noneHere,
            new Some($clearHref),
            $groups,
            $owners,
        );
    }

    /**
     * The filter by whose the records are, as the page shows it.
     */
    private function ownerFilterData(OwnerFilter $filter): ListOwnerFilterData
    {
        return ListOwnerFilterData::of($filter, $this->address);
    }

    /**
     * What is chosen, searched and paged now, as the query of an address; empty for the list as it starts.
     */
    private function listState(): string
    {
        return http_build_query($this->address->listValues($this->filterGroupNames()));
    }

    /**
     * The groups the list is narrowed by, read from the page once: its own filters first.
     *
     * @return list<ListFilterGroup>
     */
    private function readFilterGroups(): array
    {
        return $this->fetchedFilterGroups ??= [
            ...$this->filterType()->map(ListFilterGroup::ofFilters(...)),
            ...$this->filterGroups(),
            ...$this->addedFilterGroups(),
        ];
    }

    /**
     * What other domains let the list be narrowed by; nothing for records the page reads no query of.
     *
     * @return list<ListFilterGroup>
     */
    private function addedFilterGroups(): array
    {
        return $this->listQuery()->records()
            ->map(fn (Builder $records): array => $this->addedFilters->groupsFor($this->scoped($records), $this->address))
            ->getOrElse([]);
    }

    /**
     * The values of the address that hold the choices of the groups.
     *
     * @return list<string>
     */
    private function filterGroupNames(): array
    {
        return array_column($this->readFilterGroups(), 'name');
    }

    /**
     * The links of each group by its name, counted once.
     *
     * @return array<string, list<PageLinkData>>
     */
    private function readChoices(): array
    {
        if (! isset($this->fetchedChoices)) {
            $choices = array_map($this->choicesOf(...), $this->readFilterGroups());

            $this->fetchedChoices = array_combine($this->filterGroupNames(), $choices);
        }

        return $this->fetchedChoices;
    }

    /**
     * A link per choice of the group, the chosen one marked current; the first choice leaves the address.
     *
     * @param  ListFilterGroup  $group
     * @return list<PageLinkData>
     */
    private function choicesOf(ListFilterGroup $group): array
    {
        $chosen = $group->chosenIn($this->address);
        $links = [];

        foreach (array_map(strval(...), array_keys($group->choices)) as $value) {
            $href = $this->address->linkWith([
                $group->name => $value === $group->firstValue() ? null : $value,
                ListPageAddress::PAGE => null,
            ]);

            $link = PageLinkData::of($group->choices[$value], $href, $value === $chosen);

            $links[] = $this->countOf($group, $value)->map($link->withCount(...))->getOrElse($link);
        }

        return $links;
    }

    /**
     * How many records the choice leaves; none for a group that does not count them, or a list that cannot.
     *
     * @param  ListFilterGroup  $group
     * @param  string  $value
     * @return Option<int>
     */
    private function countOf(ListFilterGroup $group, string $value): Option
    {
        if (array_key_exists($value, $group->counts)) {
            return new Some($group->counts[$value]);
        }

        if (! $group->isCounted) {
            return None::create();
        }

        return $this->listQuery()->count(function (Builder $query) use ($group, $value): void {
            ($group->narrow)($this->scoped($query), $value);
        });
    }

    /**
     * What the list shows when the filter that is on leaves nothing; none while the first one, which is no filter, is on.
     *
     * @param  list<list<PageLinkData>>  $groups  the choices of the filter, then those of each group
     * @return Option<PageNoticeData>
     */
    private function noneHereNotice(array $groups): Option
    {
        $filters = array_merge(...array_map(array_slice(?, 1), $groups));
        $chosen = array_filter($filters, static fn (PageLinkData $choice): bool => $choice->isCurrent);
        $chat = $this->chosenOwners()->map(static fn (ChosenOwnerGroup $owners): string => $owners->group->label);

        return Option::fromValue(implode(' · ', [...array_column($chosen, 'label'), ...$chat]))->map(
            fn (string $filter): PageNoticeData => PageNoticeData::of(
                $this->emptyNotice()->icon,
                __('core.list.filter_menu.none_here', ['lower_title' => $this->lowerTitle()]),
                __('core.list.filter_menu.is_on', ['filter' => $filter]),
            ),
        );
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

        $title = ['lower_title' => $this->lowerTitle()];

        $search = ListSearchData::ofRequest(
            $this->address,
            __('core.list.list_search.label', $title),
            __('core.list.list_search.no_match', $title),
        );

        return new Some($search);
    }

    /**
     * The action that follows a link of the page, for its menu.
     */
    private static function actionOf(PageLinkData $link): PageActionData
    {
        return PageActionData::visit($link->label, $link->href);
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
        return $type::from(ListFilterGroup::ofFilters($type)->chosenIn($this->address));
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
     * Whether the list is narrowed by words.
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
    final protected function listQuery(): ListSource
    {
        return $this->fetchedQuery ??= $this->query();
    }

    /**
     * The words searched for; empty while nothing is searched.
     */
    protected function searchWords(): string
    {
        return $this->address->searchWords();
    }

    /**
     * The page's title as it reads inside a sentence.
     */
    private function lowerTitle(): string
    {
        return mb_strtolower($this->title());
    }

    /**
     * The pending action, read again after each of its events; nothing for a page without such events.
     */
    private function readPendingAction(): LiveProp|ClosureLazy
    {
        $events = $this->pendingActionReloadSignals();

        if ($events === []) {
            return DataResolver::lazyReadOf(None::create(...));
        }

        return DataResolver::liveReadOf($this->pendingAction(...), $events);
    }
}
