<?php

declare(strict_types=1);

namespace App\Http\Pages\ListPage\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * One filter of a list page, a case of the enum the page names: its label, and how it narrows the page's query.
 * The enum's first case is the filter a page shows when none is chosen.
 */
interface ListFilter
{
    /**
     * The filter's name as the list shows it.
     */
    public function label(): string;

    /**
     * @param  Builder<covariant Model>  $query
     */
    public function narrow(Builder $query): void;
}
