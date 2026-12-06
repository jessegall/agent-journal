<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentFocus;
use App\Resolvers\Agents\Generated\AgentFocusResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\CollectionResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\OptionResolver;
use App\Support\Resolver\PaginatorResolver;
use App\Support\Resolver\RecordResolver;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentFocus records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentFocusResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<AgentFocus>
 *
 * @method static ScopedRecords<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>> ofAgent(string $agentId)
 * @method static ScopedRecords<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>> onRecords(list<RecordIdentity> $records)
 */
class AgentFocusResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentFocusResolverMakers<T>
     */
    use AgentFocusResolverMakers;

    /**
     * The agent's focus, locked; none before its first.
     *
     * @return ScopedRecords<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>>
     */
    protected static function scopeOfAgent(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }

    /**
     * The focuses on these records, one at most for each.
     *
     * @param  list<RecordIdentity>  $records
     * @return ScopedRecords<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>>
     */
    protected static function scopeOnRecords(array $records): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecords($records)->limit(count($records)));
    }
}
