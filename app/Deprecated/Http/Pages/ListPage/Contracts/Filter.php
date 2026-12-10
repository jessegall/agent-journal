<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Contracts;

use App\Deprecated\Http\ListPage\ItemQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Anything that filters a query: a list page's filters, and the filters a read or a loader applies.
 *
 * @template TQuery of Builder<covariant Model>|ItemQuery<mixed>
 *
 * @deprecated
 */
interface Filter
{
    /**
     * @param  TQuery  $query
     */
    public function filter(object $query): void;
}
