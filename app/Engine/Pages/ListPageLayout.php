<?php

declare(strict_types=1);

namespace App\Engine\Pages;

use App\Engine\Pages\Data\ListFiltersData;
use App\Engine\Pages\Data\ListFrameData;
use App\Engine\Pages\Data\ListPageItemData;
use App\Engine\Pages\Data\ListPagePagerData;
use App\Engine\Pages\Data\ListResultsData;
use App\Engine\Pages\Data\PageNoticeData;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Inertia\Response;
use Inertia\ResponseFactory;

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

    final public function __invoke(Request $request, ResponseFactory $inertia): Response
    {
        $paginator = $this->query()->paginate(self::PAGE_SIZE)->withQueryString();
        $items = array_map($this->itemOf(...), $paginator->items());
        $pager = ListPagePagerData::fromPaginator($paginator);
        $total = $paginator->total();
        $props = [
            'results' => new ListResultsData($items, $pager, $total, $total === 0),
            'frame' => new ListFrameData($this->title(), $this->emptyNotice()),
            'filters' => new ListFiltersData($this->listHref()),
            'selectedKey' => $this->selectedKey($request),
        ];

        return $inertia->render($this->component(), [...$props, ...$this->props($request)]);
    }

    /**
     * The page's Vue component, such as inboxes/Index, found under its domain's resources/js/pages.
     */
    abstract protected function component(): string;

    abstract protected function title(): string;

    /**
     * Every record the page lists, in its order.
     *
     * @return Builder<TModel>
     */
    abstract protected function query(): Builder;

    /**
     * @param  TModel  $record
     */
    abstract protected function itemOf(Model $record): ListPageItemData;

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
     * The page's own props, beside the list's.
     *
     * @return array<string, mixed>
     */
    protected function props(Request $request): array
    {
        return [];
    }
}
