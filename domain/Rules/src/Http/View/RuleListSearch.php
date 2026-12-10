<?php

declare(strict_types=1);

namespace Domain\Rules\Http\View;

use App\Http\Pages\ListPage\Contracts\SearchProvider;
use App\Support\TextSearch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows the Rules page to the rules whose text holds the words searched for.
 *
 * @deprecated
 */
final readonly class RuleListSearch implements SearchProvider
{
    public function searchFor(Builder $query, string $words): void
    {
        TextSearch::filter($query, 'text', $words);
    }
}
