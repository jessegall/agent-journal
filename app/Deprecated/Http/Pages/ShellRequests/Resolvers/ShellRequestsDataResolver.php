<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ShellRequests\Resolvers;

use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;
use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Http\Requests\Processes\ShellRequestsRequest;
use App\Deprecated\Http\View\Processes\RequestList;
use App\Deprecated\Processes\Data\RequestListItemData;
use App\Deprecated\Shell\Enums\RequestStatus;
use App\Deprecated\Shell\Models\ShellRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends PageDataResolver<RequestList>
 */
#[Scoped]
final class ShellRequestsDataResolver extends PageDataResolver
{
    private const int PAGE_SIZE = 25;

    public function __construct(private readonly ShellRequestsRequest $request) {}

    protected function resolveValue(): RequestList
    {
        $matching = $this->matchingRequests();
        $total = (clone $matching)->count();
        $browsable = min($total, ShellRequestsRequest::LAST_PAGE * self::PAGE_SIZE);
        $lastPage = max(1, (int) ceil($browsable / self::PAGE_SIZE));
        $page = min($this->request->page(), $lastPage);

        $pages = $matching->paginate(self::PAGE_SIZE, page: $page, total: $browsable);
        $pages->appends($this->request->pagerQuery());
        $items = $pages->getCollection()->map(self::itemOf(...));

        $requestItems = array_values($items->all());
        $pager = ListPagePagerData::fromPaginator($pages);
        $hasAnyRequest = $total > 0 || ShellRequest::query()->exists();

        return new RequestList($requestItems, $total, $pager, $hasAnyRequest, RequestStatus::cases());
    }

    private static function itemOf(ShellRequest $request): RequestListItemData
    {
        $address = route('processes.shell-request', ['request' => $request->id], false);

        return RequestListItemData::fromRequest($request, $address);
    }

    /**
     * @return Builder<ShellRequest>
     */
    private function matchingRequests(): Builder
    {
        $search = $this->request->search();
        $status = $this->request->status();
        $matching = ShellRequest::query();

        if ($search !== null) {
            $matching->withOperation($search);
        }

        if ($status !== null) {
            $matching->withStatus($status);
        }

        return $this->request->sort()->apply($matching);
    }
}
