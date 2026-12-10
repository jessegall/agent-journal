<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use App\Deprecated\Http\Pages\ListPage\Contracts\Filter;

/**
 * One filter of a list page whose query is a database query, a case of the enum the page names. The case a page
 * shows when none is chosen has the value ''.
 *
 * @extends Filter<Builder<covariant Model>>
 *
 * @deprecated
 */
interface ListFilter extends Filter
{
    /**
     * The filter's name as the list shows it.
     */
    public function label(): string;
}
