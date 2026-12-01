<?php

declare(strict_types=1);

namespace App\Http\View\Sharing;

use App\Http\Requests\Sharing\ShareListRequest;
use App\Models\Sharing\Share;
use App\Models\Sharing\ShareGatewayConfiguration;
use App\Sharing\Data\ShareFiltersData;
use App\Sharing\Data\ShareRowData;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Shares page: the owner's shares and proposals by the filters, newest first, a page at a time, with their gateways.
 * No address is ever read for the list.
 */
#[TypeScript]
final class SharesPage extends Data
{
    private const int ROWS = 25;

    public readonly ShareFiltersData $filters;

    public readonly Lazy|ShareList $shares;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(ShareListRequest::class)]
        public readonly ShareListRequest $request,
    ) {
        $this->filters = $this->request->filters();
        $this->shares = Lazy::closure(fn () => $this->resolveShares());
    }

    // ----------[ Resolvers ]----------

    private function resolveShares(): ShareList
    {
        $found = Share::findListPage($this->filters->toFilters(), self::ROWS);
        $rows = array_slice($found, 0, self::ROWS);

        $gatewayKeys = ShareGatewayConfiguration::resolveGatewayKeysOf(array_values(array_unique(
            array_filter(array_map(fn (Share $share) => $share->share_gateway_configuration_id, $rows)),
        )));

        $last = $rows === [] ? null : $rows[array_key_last($rows)];

        return new ShareList(
            array_map(fn (Share $share) => ShareRowData::fromShare($share, $gatewayKeys), $rows),
            $last instanceof Share && count($found) > self::ROWS ? $last->id : null,
        );
    }
}
