<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Sharing\ShareListRequest;
use App\Http\View\Sharing\ShareList;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareListPageResolver;
use App\Sharing\Data\ShareListItemData;
use App\Sharing\Models\Share;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Support\Collection;
use Inertia\ScrollMetadata;

/**
 * The owner's shares and proposals the Shares page's filters find, newest first, a page at a time, with their
 * gateways; no address is ever read for the list.
 *
 * @extends PageDataResolver<ShareList>
 *
 * @implements ScrollPageResolver<ShareList>
 */
#[Scoped]
final class SharesDataResolver extends PageDataResolver implements ScrollPageResolver
{
    public function __construct(private readonly ShareListRequest $request) {}

    protected function resolveValue(): ShareList
    {
        $filters = $this->request->toData()->toFilters();
        $found = ShareListPageResolver::filteredBy($filters)->resolve();
        $items = $found->take(Share::LIST_PAGE_SIZE);

        $ids = $this->gatewayIds($items);

        $gatewayKeys = ShareGatewayConfigurationResolver::gatewayKeysFor($ids)->resolve();

        $last = $items->last();

        return ShareList::from([
            'items' => $items->map(fn (Share $share) => ShareListItemData::fromShare($share, $gatewayKeys))->all(),
            'after' => $last instanceof Share && count($found) > Share::LIST_PAGE_SIZE ? $last->id : null,
        ]);
    }

    public static function itemsField(): string
    {
        return 'items';
    }

    public function pagesAround(mixed $page): ScrollMetadata
    {
        return new ScrollMetadata(
            'after',
            nextPage: $page->after,
            currentPage: $this->request->toData()->after ?? 1,
        );
    }

    /**
     * @param  Collection<int, Share>  $shares
     * @return list<string>
     */
    private function gatewayIds(Collection $shares): array
    {
        return [...$shares->map(fn (Share $share) => $share->share_gateway_configuration_id)
            ->filter(fn (string|null $id = null) => $id !== null && $id !== '' && $id !== '0')
            ->unique()];
    }
}
