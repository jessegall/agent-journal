<?php

declare(strict_types=1);

namespace App\Http\Filters\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One filter of a list page, a case of the page's filter enum: its label, and how it narrows the list's query. The
 * enum's first case shows when none is chosen, and its link carries no filter.
 */
interface ListFilter
{
    /**
     * The filter's label, as its button shows it.
     */
    public function label(): string;

    /**
     * Narrows the list's query to what the filter shows.
     *
     * @param  Builder<covariant Model>  $query
     */
    public function filter(Builder $query): void;
}
