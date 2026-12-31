<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Data\PageComponentData;
use App\Engine\Domains\Contracts\ListSource;
use App\Engine\Domains\QueryPlans\Attributes\ReadsWholeTable;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\ReloadSignalReader;
use App\Engine\Records\Dto\Audience;
use App\Engine\Records\Events\RecordShareEvent;
use App\Engine\Records\Events\RecordTransferEvent;
use App\Engine\Records\RecordReference;
use App\Enums\Icon;
use App\Http\Attributes\DataResolver;
use App\Http\Attributes\DiffersPerPage;
use App\Http\Data\CreationFormData;
use App\Http\Data\DialogDraftData;
use App\Http\Data\ListDetailData;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListFrameData;
use App\Http\Data\ListLandingData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\ListResultsData;
use App\Http\Data\ListSearchData;
use App\Http\Data\ListSectionData;
use App\Http\Data\PageActionData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\PhoneTabsData;
use App\Http\Data\ReaderSectionData;
use App\Http\Data\WayData;
use App\Http\Dto\ChosenOwnerGroup;
use App\Http\Dto\OwnerFilter;
use App\Http\Examples\ExampleAddress;
use App\Http\Examples\ExampleId;
use App\Http\Examples\ListPageExample;
use App\Http\Filters\AddedFilterReader;
use App\Http\Filters\Contracts\ListFilter;
use App\Http\Filters\ListFilterGroup;
use App\Http\Filters\ListFilters;
use App\Http\Filters\ListScopes;
use App\Http\Layouts\Exceptions\ListItemMissing;
use App\Http\Layouts\Exceptions\WayLineMissing;
use App\Http\Layouts\Resolvers\DialogDraftResolver;
use App\Http\Menus\Data\MenuGroupData;
use App\Http\Menus\Data\MenuReferenceData;
use App\Http\Menus\ListMenuReader;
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
use Illuminate\Support\Uri;
use Inertia\LiveProp;
use Override;
use Spatie\LaravelData\Attributes\Computed;
use Spatie\LaravelData\Attributes\DataCollectionOf;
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
#[ReadsWholeTable('a list page counts and searches every record it lists')]
abstract class ListPageLayout extends PageObject implements Screen
{
    protected const int PAGE_SIZE = 50;

    /**
     * The key of the menu group with the way to the example.
     */
    private const string EXAMPLE_GROUP = 'example';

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

    #[Hidden, FromContainer(ListMenuReader::class)]
    public ListMenuReader $listMenus;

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

    #[Hidden, FromContainer(ExampleAddress::class)]
    public ExampleAddress $examples;

    /**
     * The records the page gave when it was first read; none before.
     *
     * @var ListSource<TRecord>
     */
    private ListSource $fetchedQuery;

    /**
     * What the list can be narrowed by, as first asked for; none before.
     */
    private ListFilters $fetchedFilters;

    /**
     * The scopes the page declares, as first read; none before.
     */
    private ListScopes $fetchedScopes;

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
        get => DataResolver::liveReadWithLateEvents($this->shownLanding(...), $this->shownLandingEvents(...));
    }

    /**
     * The cards of the landing page, one for each way to add a record; none while the landing page is not seen.
     *
     * @var LiveProp|list<WayData>
     */
    #[Computed, DiffersPerPage]
    #[DataCollectionOf(WayData::class)]
    public LiveProp|array $landingCards {
        get => DataResolver::liveReadWithLateSignals($this->shownCards(...), $this->shownCardSignals(...));
    }

    /**
     * The list's filters and its address without one, read again on a list whose records change what the filters say.
     */
    #[Computed]
    public LiveProp|ClosureLazy|ListFiltersData $filters {
        get {
            if ($this->filterReloadSignals() === []) {
                return Lazy::closure($this->buildFilters(...));
            }

            return DataResolver::liveReadWithLateSignals($this->buildFilters(...), $this->filterReloadSignals(...));
        }
    }

    /**
     * The draft of a creation dialog the address names, which fills the dialog; read again as a draft changes, while the
     * address names one.
     *
     * @var LiveProp|Option<DialogDraftData>
     */
    #[Computed]
    public LiveProp|Option $dialogDraft {
        get => DataResolver::liveReadWithLateSignals(
            $this->dialogDrafts->resolve(...),
            $this->dialogDrafts->reloadSignals(...),
        );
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
        return $this->dialogDrafts->drafted($this->creationForms());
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
     * The event groups that change the list's items: those its records name, and for records that belong to somebody every
     * share of a list in groups, which says with whom each record is shared, and otherwise every change of hands, unless
     * the page lists them its own way.
     *
     * @return list<class-string>
     */
    protected function resultReloadSignals(): array
    {
        $query = $this->listQuery();
        $groups = $query->reloadSignals($this->reloadSignals);

        if ($query->ownerColumn()->isEmpty()) {
            return $groups;
        }

        return [...$groups, $this->isGroupedByOwner() ? RecordShareEvent::class : RecordTransferEvent::class];
    }

    /**
     * Those a share with changes which records the list holds, beside what a list in groups says of them: what the agent of
     * the chosen group belongs to.
     *
     * @return list<Audience>
     */
    protected function shareAudiences(): array
    {
        return $this->chosenOwners()
            ->map(static fn (ChosenOwnerGroup $chosen): array => $chosen->audiences())
            ->getOrElse([]);
    }

    /**
     * The broadcasts that reload the items after their displayed records change.
     *
     * @return list<string>
     */
    protected function resultReloadEvents(): array
    {
        return $this->eventsOf($this->resultReloadSignals());
    }

    /**
     * The event groups that change what the filters say; none for a list whose filters stay as they are.
     *
     * @return list<class-string>
     */
    protected function filterReloadSignals(): array
    {
        return [];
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
     * The event groups that change the landing page: those of the list, unless the page names fewer. It says of no record
     * with whom it is shared, so of the shares only a change of hands counts.
     *
     * @return list<class-string>
     */
    protected function landingReloadSignals(): array
    {
        return array_map(
            static fn (string $group): string => $group === RecordShareEvent::class
                ? RecordTransferEvent::class
                : $group,
            $this->resultReloadSignals(),
        );
    }

    /**
     * The names under which those groups reach the page: wherever they happen, unless the page names the records it shows.
     *
     * @return list<string>
     */
    protected function landingReloadEvents(): array
    {
        return $this->eventsOf($this->landingReloadSignals());
    }

    /**
     * Whether a record of the list can change hands, so it stands under another owner.
     */
    protected function hasTransfers(): bool
    {
        return true;
    }

    /**
     * The names under which the groups reach the page, with for a list that hears a change of hands alone each share with
     * those who change which records it holds.
     *
     * @param  list<class-string>  $groups
     * @return list<string>
     */
    private function eventsOf(array $groups): array
    {
        $listened = $this->listenedGroups($groups);
        $events = array_map(DataResolver::broadcastNameOf(...), $listened);

        if (! in_array(RecordTransferEvent::class, $groups, true)) {
            return $events;
        }

        $places = array_map(
            static fn (Audience $audience): RecordReference => RecordReference::fromText($audience->toText()),
            $this->shareAudiences(),
        );

        return [...$events, ...DataResolver::broadcastNamesAt([RecordShareEvent::class], $places)];
    }

    /**
     * Those names; none while something of its own stands beside the list, as the landing page is not seen then.
     *
     * @return list<string>
     */
    private function shownLandingEvents(): array
    {
        if ($this->slotComponent()->isDefined()) {
            return [];
        }

        return $this->landingReloadEvents();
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
     * The ways to add a record, with that of a draft and those other domains add.
     *
     * @return list<WayData>
     */
    private function shownCards(): array
    {
        if (! $this->showsCards()) {
            return [];
        }

        return [
            ...$this->ways(),
            ...$this->dialogDrafts->wayOf($this->actions()),
            ...$this->landingWays->waysOf($this),
        ];
    }

    /**
     * The event groups that change those cards; none while they are not seen.
     *
     * @return list<class-string>
     */
    private function shownCardSignals(): array
    {
        if ($this->showsCards()) {
            return $this->cardReloadSignals();
        }

        return [];
    }

    /**
     * Whether the cards are seen: nothing of its own stands beside the list, and its landing page has them.
     */
    private function showsCards(): bool
    {
        return $this->slotComponent()->isEmpty() && $this->hasCards();
    }

    /**
     * Whether the landing page has cards; not for a page with another landing page or none.
     */
    protected function hasCards(): bool
    {
        return true;
    }

    /**
     * The event groups that change the cards; none for a page whose cards stay the same.
     *
     * @return list<class-string>
     */
    protected function cardReloadSignals(): array
    {
        return [];
    }

    /**
     * The landing page beside the list while none of its records is chosen, also while it has none: its line and its
     * sections; none for a page whose items open elsewhere.
     *
     * @return Option<ListLandingData>
     */
    protected function landing(): Option
    {
        $chosenLine = $this->chosenOwners()->map($this->chosenLine(...));
        $landingLine = $chosenLine->isDefined() ? $chosenLine : $this->landingLine();
        $line = $landingLine->getOrCall(Optional::create(...));

        $landing = ListLandingData::from([
            'line' => $line,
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
        return $this->listFilters()->ownerFilter()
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
            'hiddenGroupCount' => $list->hiddenGroupCount,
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
        $listState = $this->listFilters()->state();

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
        $counted = $this->countedRecords()->flatMap($this->countIn(...))->getOrElse($total);

        return ListResultsData::from([
            'items' => $this->besideList([...$onTop, ...$listed]),
            'pager' => $pager,
            'total' => $counted + $this->countedOnTop(),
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
     * Whether the page has nothing to show: a list without records that no search or filter narrows, and nothing beside
     * it.
     */
    private function isBlank(int $total): bool
    {
        return $total === 0 && ! $this->isNarrowed() && ! $this->hasMoreThanRecords();
    }

    /**
     * Whether the page shows something beside a list without records, such as what the journal ships; not unless the page
     * says so.
     */
    protected function hasMoreThanRecords(): bool
    {
        return false;
    }

    /**
     * Whether a search or another choice than the first of a group narrows the list.
     */
    private function isNarrowed(): bool
    {
        return Option::fromValue($this->searchWords())->isDefined() || $this->listFilters()->isAnyChosen();
    }

    /**
     * Items of another sort that stand above the records of the first page, such as drafts; none unless the page has
     * them.
     *
     * @return list<ListPageItemData>
     */
    protected function itemsOnTop(): array
    {
        return [];
    }

    /**
     * How many of the items on top the head of the list counts too; none unless the page says so.
     */
    protected function countedOnTop(): int
    {
        return 0;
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
        $this->listFilters()->narrow($query);
    }

    /**
     * What the list can be narrowed by.
     */
    private function listFilters(): ListFilters
    {
        return $this->fetchedFilters ??= new ListFilters(
            $this->listQuery(),
            $this->address,
            $this->listScopes(),
            $this->ownerFilters,
            $this->addedFilters,
            $this->ownFilterGroups(...),
        );
    }

    /**
     * The scopes the page and the pages it extends declare.
     */
    private function listScopes(): ListScopes
    {
        return $this->fetchedScopes ??= ListScopes::ofPage(static::class, $this->address->request);
    }

    /**
     * The groups the page itself lets the list be narrowed by: its filter first.
     *
     * @return list<ListFilterGroup>
     */
    private function ownFilterGroups(): array
    {
        return [...$this->filterType()->map(ListFilterGroup::ofFilters(...)), ...$this->filterGroups()];
    }

    /**
     * The chat, or the other group, the address narrows the list to; none for the records of all of them.
     *
     * @return Option<ChosenOwnerGroup>
     */
    final protected function chosenOwners(): Option
    {
        return $this->listFilters()->chosenOwners();
    }

    /**
     * What is chosen in each group of filters that stands on another choice than its first, by the name of the group.
     *
     * @return array<string, string>
     */
    final protected function chosenFilterValues(): array
    {
        return $this->listFilters()->chosenValues();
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
        return $this->listScopes()->applyTo($query);
    }

    /**
     * The menu's groups from the page's actions, its views and its filters.
     *
     * @param  PageActionSetData  $actions
     * @return list<MenuGroupData>
     */
    private function menuGroupsOf(PageActionSetData $actions): array
    {
        $groups = $this->listMenus->groupsOf($actions, $this->views(), $this->listFilters()->pageChoices());

        return [...$this->layoutMenuGroups(), ...$groups, ...$this->exampleMenuGroups()];
    }

    /**
     * The way to the example of the page, as the last group of its menu; none for a page without one.
     *
     * @return list<MenuGroupData>
     */
    private function exampleMenuGroups(): array
    {
        return $this->exampleHref()
            ->map(static fn (string $href): array => [
                MenuGroupData::ofActions(self::EXAMPLE_GROUP, [
                    PageActionData::visit(__('core.frontend.example.see'), $href)->withIcon(Icon::Eye),
                ]),
            ])
            ->getOrElse([]);
    }

    /**
     * The address of the example of the list; none for a list without one.
     *
     * @return Option<string>
     */
    private function exampleHref(): Option
    {
        return $this->examples->findOf(Uri::of($this->listHref())->path());
    }

    /**
     * The values of the page with the made-up items of its example in the place of its records.
     *
     * @param  ListPageExample  $example
     * @param  Option<string>  $opened  the key of the item that is open; none for the list alone
     * @return array<string, mixed>
     */
    final public function exampleValues(ListPageExample $example, Option $opened): array
    {
        $listHref = $this->exampleHref()->getOrElse($this->listHref());
        $items = array_map(self::exampleItem($example, ?), $example->items());
        $isListShown = $opened->isEmpty();

        $results = ListResultsData::from([
            'items' => $items,
            'pager' => ListPagePagerData::ofOnePage(),
            'total' => count($items),
            'isBlank' => false,
            'sections' => $this->exampleSections($example, $items),
        ]);

        $detail = $opened->flatMap(static fn (): Option => $example->reader())->map(
            fn (PageComponentData $component): ListDetailData => new ListDetailData($component, $this->isListHidden()),
        );

        return [
            'results' => $results,
            'frame' => $this->exampleFrame(),
            'filters' => ListFiltersData::ofChoices($listHref, [], new None()),
            'landing' => Option::when($isListShown, $example->landing(...)),
            'landingCards' => $isListShown && $this->hasCards() ? $this->ways() : [],
            'detail' => $detail,
            'selectedKey' => $opened->map(ExampleId::of(...)),
            'pendingAction' => new None(),
            'dialogDraft' => new None(),
        ];
    }

    /**
     * The item with the address of its own example and the mark of its menu.
     */
    private static function exampleItem(ListPageExample $example, ListPageItemData $item): ListPageItemData
    {
        $key = ExampleId::keyIn($item->key);

        return $item->withContextMenu(MenuReferenceData::to(RecordMenu::class, $item->key))->openingAt(
            Option::when($example->openedPage()->isDefined(), static fn (): string => $example->hrefOf($key)),
        );
    }

    /**
     * The sections that hold one of the made-up items: those of the status of the page, or the example's own.
     *
     * @param  ListPageExample  $example
     * @param  list<ListPageItemData>  $items
     * @return list<ListSectionData>
     */
    private function exampleSections(ListPageExample $example, array $items): array
    {
        $keys = array_merge(...array_map(static fn (ListPageItemData $item): array => [...$item->section], $items));

        $sections = $this->statusSections()
            ->map(static fn (StatusSectionReader $sections): array => $sections->sectionsHolding($keys))
            ->getOrCall($example->sections(...));

        return array_values(array_filter($sections, self::holdsItems(...)));
    }

    /**
     * The frame of the page around its example, with the actions the page always has.
     */
    private function exampleFrame(): ListFrameData
    {
        return ListFrameData::builder()
            ->title($this->title())
            ->actions($this->exampleActions())
            ->note($this->note())
            ->empty($this->emptyNotice())
            ->itemComponent($this->itemComponent()->getOrCall(Optional::create(...)))
            ->topComponent($this->topComponent()->getOrCall(Optional::create(...)))
            ->phoneTabs(Optional::create())
            ->forms($this->creationForms())
            ->menu(new None())
            ->exampleHref(new None())
            ->build();
    }

    /**
     * The actions the page shows in its example; a page whose actions come from its records names those that always stay.
     */
    protected function exampleActions(): PageActionSetData
    {
        return $this->actions();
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
        $forms = $this->dialogDrafts->drafted($this->creationForms());
        $actions = $this->actions();
        $menu = $this->listMenus->menuOf($this->menuGroupsOf($actions), $this->listHref());

        return ListFrameData::builder()
            ->title($this->title())
            ->actions($actions)
            ->note($this->note())
            ->empty($this->emptyNotice())
            ->itemComponent($itemComponent)
            ->topComponent($topComponent)
            ->phoneTabs($this->phoneTabs()->getOrElse(Optional::create()))
            ->forms($forms)
            ->menu($menu)
            ->exampleHref($this->exampleHref())
            ->build();
    }

    /**
     * The list's filters, its search and its address without any.
     */
    private function buildFilters(): ListFiltersData
    {
        $filters = $this->listFilters();
        $noneHere = $filters->chosenWords()->map($this->noneHereNotice(...));

        return $filters->shownAt($this->listHref(), $this->listSearch(), $noneHere);
    }

    /**
     * What the list shows when the filter with the words leaves nothing.
     */
    private function noneHereNotice(string $filter): PageNoticeData
    {
        return PageNoticeData::of(
            $this->emptyNotice()->icon,
            __('core.list.filter_menu.none_here', ['lower_title' => $this->lowerTitle()]),
            __('core.list.filter_menu.is_on', ['filter' => $filter]),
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

    /**
     * The groups of events the list listens to.
     *
     * @param  list<class-string>  $groups
     * @return list<class-string>
     */
    private function listenedGroups(array $groups): array
    {
        if ($this->hasTransfers()) {
            return $groups;
        }

        return array_values(array_diff($groups, [RecordTransferEvent::class]));
    }
}
