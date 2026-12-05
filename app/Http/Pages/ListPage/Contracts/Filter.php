<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Contracts;

use App\Http\Pages\ListPage\ItemQuery;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Anything that filters a query: a list page's filters, and the filters a read or a loader applies.
 *
 * @template TQuery of Builder<covariant Model>|ItemQuery<mixed>
 */
interface Filter
{
    /**
     * @param  TQuery  $query
     */
    public function filter(object $query): void;
}
