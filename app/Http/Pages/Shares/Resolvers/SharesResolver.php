<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Resolvers;

use App\Http\Contracts\ScrollPageResolver;
use App\Http\Pages\PageDataResolver;
use App\Http\Requests\Sharing\ShareListRequest;
use App\Http\View\Sharing\ShareList;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Data\ShareListItemData;
use App\Sharing\Models\Share;
use Illuminate\Container\Attributes\Scoped;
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
final class SharesResolver extends PageDataResolver implements ScrollPageResolver
{
    private const int ITEMS = 25;

    public function __construct(private readonly ShareListRequest $request) {}

    protected function resolveValue(): ShareList
    {
        $found = array_values(ShareResolver::filteredNewestFirst($this->request->toData()->toFilters(), self::ITEMS)->many()->resolve()->all());
        $items = array_slice($found, 0, self::ITEMS);

        $ids = $this->gatewayIds($items);

        $gatewayKeys = ShareGatewayConfigurationResolver::gatewayKeysFor($ids)->resolve();

        $last = $this->last($items);

        return ShareList::from([
            'items' => array_map(fn (Share $share) => ShareListItemData::fromShare($share, $gatewayKeys), $items),
            'after' => $last instanceof Share && count($found) > self::ITEMS ? $last->id : null,
        ]);
    }

    public function itemsField(): string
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
     * @param  list<Share>  $items
     */
    private function last(array $items): Share|null
    {
        if ($items === []) {
            return null;
        }

        return $items[array_key_last($items)];
    }

    /**
     * @param  list<Share>  $shares
     * @return list<string>
     */
    private function gatewayIds(array $shares): array
    {
        $assignedIds = array_map(fn (Share $share) => $share->share_gateway_configuration_id, $shares);
        $gatewayIds = array_filter($assignedIds);
        $unique = array_unique($gatewayIds);

        return array_values($unique);
    }
}
