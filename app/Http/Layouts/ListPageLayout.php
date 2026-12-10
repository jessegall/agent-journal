<?php

declare(strict_types=1);

namespace App\Http\Layouts;

use App\Http\Data\ListFiltersData;
use App\Http\Data\ListFrameData;
use App\Http\Data\ListPageItemData;
use App\Http\Data\ListPagePagerData;
use App\Http\Data\ListResultsData;
use App\Http\Data\PageActionSetData;
use App\Http\Data\PageComponentData;
use App\Http\Data\PageNoticeData;
use App\Http\Data\RecordReaderData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\ResponseFactory;
use PhpOption\None;
use PhpOption\Option;
use Spatie\LaravelData\Optional;

/**
 * A list page of a rebuilt domain, drawn by the Vue ListPageLayout. A page names its component, its title, the query
 * of what it lists, how one record shows as an item and its empty notice; the layout pages the query and sends the
 * props: results, frame, filters and the selected key, with the page's own props beside them.
 *
 * @template TModel of Model
 */
abstract class ListPageLayout
{
    private const int PAGE_SIZE = 50;

    private const string RECORD_READER_PATH = 'components/reader/RecordReader';

    /**
     * Renders one page of the list with its items, pager and frame.
     */
    final public function __invoke(Request $request, ResponseFactory $inertia): Response
    {
        $paginator = $this->query()->paginate(self::PAGE_SIZE)->withQueryString();
        $items = array_map($this->itemOf(...), $paginator->items());
        $pager = ListPagePagerData::fromPaginator($paginator);
        $total = $paginator->total();

        $reader = $this->reader($request);
        $props = [
            'results' => new ListResultsData($items, $pager, $total, $total === 0),
            'frame' => $this->frame($reader),
            'filters' => ListFiltersData::unfiltered($this->listHref()),
            'selectedKey' => $this->selectedKey($request),
        ];

        foreach ($reader as $shown) {
            $props['reader'] = $shown;
        }

        return $inertia->render($this->component(), [...$props, ...$this->props($request)]);
    }

    /**
     * The page's Vue component, such as inboxes/Index, found under its domain's resources/js/pages.
     */
    abstract protected function component(): string;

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
     * How one record shows as an item of the list.
     *
     * @param  TModel  $record
     */
    abstract protected function itemOf(Model $record): ListPageItemData;

    /**
     * What the page says while it lists nothing.
     */
    abstract protected function emptyNotice(): PageNoticeData;

    /**
     * The address of the list without a record chosen.
     */
    abstract protected function listHref(): string;

    /**
     * The key of the item the page shows beside the list; none on the list alone.
     */
    protected function selectedKey(Request $request): string|null
    {
        return null;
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
     * The record shown beside the list, drawn by the library's record reader; none for the list alone.
     *
     * @return Option<RecordReaderData>
     */
    protected function reader(Request $request): Option
    {
        return None::create();
    }

    /**
     * The page's own props, beside the list's.
     *
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [];
    }

    /**
     * Gives the frame of the list: its title, actions and slot, the library's record reader when a record is shown.
     *
     * @param  Option<RecordReaderData>  $reader
     */
    private function frame(Option $reader): ListFrameData
    {
        $recordReader = $reader->map(self::recordReaderComponent(...));
        $slot = $this->slotComponent()->orElse($recordReader)->getOrCall(Optional::create(...));

        return new ListFrameData(
            $this->title(),
            PageActionSetData::none(),
            [],
            null,
            $this->emptyNotice(),
            Optional::create(),
            Optional::create(),
            $slot,
            [],
        );
    }

    /**
     * The library's component that draws a record reader.
     */
    private static function recordReaderComponent(): PageComponentData
    {
        return new PageComponentData(null, self::RECORD_READER_PATH);
    }
}
