<?php

declare(strict_types=1);

namespace App\Http\Pages\Shares\Resolvers;

use App\Http\Pages\Resolver;
use App\Http\Requests\Sharing\ShareListRequest;
use App\Http\View\Sharing\ShareList;
use App\Sharing\Data\ShareListItemData;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;

/**
 * The owner's shares and proposals the Shares page's filters find, newest first, a page at a time, with their
 * gateways; no address is ever read for the list.
 *
 * @extends Resolver<ShareList>
 */
final class ShareListResolver extends Resolver
{
    private const int ROWS = 25;

    public function __construct(private readonly ShareListRequest $request) {}

    public function resolve(): ShareList
    {
        $found = Share::findListPage($this->request->toData()->toFilters(), self::ROWS);
        $rows = array_slice($found, 0, self::ROWS);

        $shareGatewayConfigurationIds = array_unique(
            array_filter(array_map(fn (Share $share) => $share->share_gateway_configuration_id, $rows)),
        );

        $ids = array_values($shareGatewayConfigurationIds);

        $gatewayKeys = ShareGatewayConfiguration::resolveGatewayKeysOf($ids);

        $last = $this->last($rows);

        return ShareList::from([
            'items' => array_map(fn (Share $share) => ShareListItemData::fromShare($share, $gatewayKeys), $rows),
            'after' => $last instanceof Share && count($found) > self::ROWS ? $last->id : null,
        ]);
    }

    /**
     * @param  list<Share>  $rows
     */
    private function last(array $rows): Share|null
    {
        if ($rows === []) {
            return null;
        }

        return $rows[array_key_last($rows)];
    }
}
