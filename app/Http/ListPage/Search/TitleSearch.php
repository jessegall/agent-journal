<?php

declare(strict_types=1);

namespace App\Http\ListPage\Search;

use App\Http\Pages\ListPage\Contracts\SearchProvider;
use App\Support\TextSearch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows a list page to the records whose title holds the words searched for, such as plans, tasks and documents.
 *
 * @deprecated
 */
final readonly class TitleSearch implements SearchProvider
{
    public function searchFor(Builder $query, string $words): void
    {
        TextSearch::filter($query, 'title', $words);
    }
}
