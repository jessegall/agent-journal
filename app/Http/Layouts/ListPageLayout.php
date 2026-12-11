<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Engine\Reflection\Reflector;
use App\Http\Attributes\Scoped;
use App\Http\Data\CreationFormData;
use App\Http\Data\ListFiltersData;
use App\Http\Data\ListFrameData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\ListResultsData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageLinkData;
use App\Http\Data\PageNoticeData;
use App\Http\Layouts\Exceptions\ListItemMissing;
use App\Http\Pages\Contracts\ListedRecord;
use App\Http\Pages\PageObject;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;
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
 * @template TModel of Model
 */
abstract class ListPageLayout extends PageObject
{
    private const int PAGE_SIZE = 50;

    /**
     * What the start state says after the page's own line.
     */
    private const string CHOOSE_ONE = 'Choose one to read it.';

    private const string RECORD_READER_PATH = 'components/reader/RecordReader';

    /**
     * The first part of every domain class's namespace; the second names the domain's folder.
     */
    private const string DOMAIN_NAMESPACE = 'Domain';

    #[Hidden, FromContainer(Request::class)]
    public Request $layoutRequest;

    /**
     * One page of the list's items, with its pager.
     */
    #[Computed]
    public ClosureLazy|ListResultsData $results {
        get => Lazy::closure($this->resultsOf(...));
    }

    /**
     * What the page shows around its items: its title, its notices and the components it names.
     */
    #[Computed]
    public ClosureLazy|ListFrameData $frame {
        get => Lazy::closure($this->frameOf(...));
    }

    /**
     * The list's filters and its address without one.
     */
    #[Computed]
    public ClosureLazy|ListFiltersData $filters {
        get => Lazy::closure($this->filtersOf(...));
    }

    /**
     * The key of the item shown beside the list; none on the list alone.
     */
    #[Computed]
    public string|null $selectedKey {
        get => $this->selectedRecordKey()->getOrElse(null);
    }

    /**
     * The page's title, above its list.
     */
    abstract protected function title(): string;

    /**
     * Every record the page lists, in its order.
     *
     * @return Builder<TModel>
     */
    abstract protected function query(): Builder;

    /**
     * How one record shows as an item of the list: as the record shows itself, unless the page lists it its own way.
     *
     * @param  TModel  $record
     */
    protected function itemOf(Model $record): ListPageItemData
    {
        if (! $record instanceof ListedRecord) {
            throw ListItemMissing::of($record::class);
        }

        return $record->toListItem();
    }

    /**
     * What the page says while it lists nothing.
     */
    abstract protected function emptyNotice(): PageNoticeData;

    /**
     * What the reader beside the list shows while nothing is chosen: the page's mark, its name, what it is for and
     * that a row opens; none for a page whose rows open elsewhere.
     *
     * @return Option<PageNoticeData>
     */
    protected function startNotice(): Option
    {
        $empty = $this->emptyNotice();
        $text = "{$empty->text} ".self::CHOOSE_ONE;

        return new Some(new PageNoticeData($empty->icon, $this->title(), $text));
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
        $component = new PageComponentData(null, self::RECORD_READER_PATH);

        return Some::create($component);
    }

    /**
     * A component of the page's own owner, by its path from the owner's resources/js folder: the domain the page
     * belongs to, or core.
     *
     * @return Option<PageComponentData>
     */
    final protected static function relativeComponent(string $path): Option
    {
        $namespace = explode('\\', static::class);
        $owner = $namespace[0] === self::DOMAIN_NAMESPACE ? $namespace[1] : null;
        $component = new PageComponentData($owner, $path);

        return Some::create($component);
    }

    /**
     * Gives one page of the list's items with its pager.
     */
    private function resultsOf(): ListResultsData
    {
        $query = $this->query();

        foreach ($this->scopes() as $scoped) {
            $scoped->applyTo($query, $this->layoutRequest);
        }

        $paginator = $query->paginate(self::PAGE_SIZE)->withQueryString();
        $items = array_values(array_map($this->itemOf(...), $paginator->items()));
        $pager = ListPagePagerData::fromPaginator($paginator);
        $total = $paginator->total();

        return new ListResultsData($items, $pager, $total, $total === 0);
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
     * Gives the frame of the list: its title, notices and slot.
     */
    private function frameOf(): ListFrameData
    {
        $slot = $this->slotComponent()->getOrCall(Optional::create(...));
        $start = $this->startNotice()->getOrCall(Optional::create(...));

        return new ListFrameData(
            $this->title(),
            $this->actions(),
            $this->views(),
            null,
            $this->emptyNotice(),
            $start,
            Optional::create(),
            $slot,
            $this->creationForms(),
        );
    }

    /**
     * Gives the list's filters: none chosen, and its address.
     */
    private function filtersOf(): ListFiltersData
    {
        return ListFiltersData::unfiltered($this->listHref());
    }
}
