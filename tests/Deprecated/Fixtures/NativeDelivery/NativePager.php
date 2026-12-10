<?php

declare(strict_types=1);

namespace Tests\Fixtures\NativeDelivery;

use App\Deprecated\Http\Pages\ListPage\Data\ListPagePagerData;
use Illuminate\Pagination\LengthAwarePaginator;

final readonly class NativePager
{
    /** @param  LengthAwarePaginator<int, mixed>  $pages */
    public function pager(LengthAwarePaginator $pages): ListPagePagerData
    {
        return ListPagePagerData::fromPaginator($pages->withQueryString());
    }
}
