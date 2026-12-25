<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawTexts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;

/**
 * Pieces of SQL a query takes, and a GraphQL query.
 */
final class QueryTexts
{
    public function unusedBefore(Builder $query, string $time): void
    {
        $query->whereRaw('coalesce(last_used_at, created_at) < ?', [$time]);
        $query->orWhereRaw("jsonb_exists(definition->'value'->'programs', ?)", [$time]);
        $query->from('messages as unread');
        $query->update(['total' => new Expression("greatest(messages.total, excluded.{$time})")]);
    }

    public function repositoriesOf(string $owner): string
    {
        $selection = "{$owner}(first: 20) { nodes { name url } }";

        return "query { {$selection} }";
    }
}
