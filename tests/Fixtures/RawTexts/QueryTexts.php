<?php

declare(strict_types=1);

namespace Tests\Fixtures\RawTexts;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Expression;

/**
 * Pieces of SQL a query takes, a GraphQL query and a script of Redis.
 */
final class QueryTexts
{
    private const string KEEP_FIRST = <<<'LUA'
        local kept = redis.call('get', KEYS[1])
        return kept or ARGV[1]
        LUA;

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
