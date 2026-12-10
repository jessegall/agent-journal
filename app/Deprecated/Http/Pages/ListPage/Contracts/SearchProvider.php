<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\ListPage\Contracts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Narrows a list page's query to the rows that match the words searched for; a page names its provider by class.
 *
 * @deprecated
 */
interface SearchProvider
{
    /**
     * @param  Builder<covariant Model>  $query
     */
    public function searchFor(Builder $query, string $words): void;
}
