<?php

declare(strict_types=1);

namespace App\Http\Agents;

use App\Http\Pages\ListPage\Contracts\SearchProvider;
use App\Support\TextSearch;
use Illuminate\Database\Eloquent\Builder;

/**
 * Narrows the Agents page to the agents whose name holds the words searched for.
 *
 * @deprecated
 */
final readonly class AgentListSearch implements SearchProvider
{
    public function searchFor(Builder $query, string $words): void
    {
        TextSearch::filter($query, 'name', $words);
    }
}
