<?php

declare(strict_types=1);

namespace Tests\Fixtures\FiltersExtendFilter;

use App\Deprecated\Http\Pages\ListPage\Contracts\Filter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A filter that implements the one filter contract.
 *
 * @implements Filter<Builder<covariant Model>>
 */
enum DemoStateFilter: string implements Filter
{
    case Open = 'open';

    /**
     * @param  Builder<covariant Model>  $query
     */
    public function filter(object $query): void
    {
        $query->where('state', $this->value);
    }
}
