<?php

declare(strict_types=1);

namespace App\Http\Pages\ShellRequests\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Processes\ShellRequestsRequest;
use App\Http\View\Processes\RequestList;
use App\Processes\Data\RequestListItemData;
use App\Shell\Enums\RequestStatus;
use App\Shell\Models\ShellRequest;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Builder;

/**
 * @extends PageDataResolver<RequestList>
 */
#[Scoped]
final class ShellRequestsResolver extends PageDataResolver
{
    private const int PAGE_SIZE = 25;

    public function __construct(private readonly ShellRequestsRequest $request) {}

    protected function resolveValue(): RequestList
    {
        $matching = $this->matchingRequests();
        $total = (clone $matching)->count();
        $lastPage = min(ShellRequestsRequest::LAST_PAGE, max(1, (int) ceil($total / self::PAGE_SIZE)));
        $page = min($this->request->page(), $lastPage);

        $items = $matching->forPage($page, self::PAGE_SIZE)->get()->map(
            fn (ShellRequest $request) => self::itemOf($request),
        );

        $requestItems = array_values($items->all());

        return new RequestList(
            $requestItems,
            $total,
            $page,
            $lastPage,
            $total > 0 || ShellRequest::query()->exists(),
            RequestStatus::cases(),
        );
    }

    private static function itemOf(ShellRequest $request): RequestListItemData
    {
        $address = route('processes.shell-request', ['request' => $request->id], false);

        return RequestListItemData::fromRequest($request, $address);
    }

    /** @return Builder<ShellRequest> */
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
