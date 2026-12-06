<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentRestart;
use App\Resolvers\Agents\Generated\AgentRestartResolverMakers;
use App\Resolvers\Contracts\ResolvesRecords as ResolvesRecordsContract;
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
 * The AgentRestart records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentRestartResolverMakers, which make:resolver rewrites.
 *
 * @template T
 *
 * @extends ModelResolver<T>
 *
 * @implements ResolvesRecordsContract<AgentRestart>
 */
class AgentRestartResolver extends ModelResolver implements ResolvesRecordsContract
{
    /**
     * @use AgentRestartResolverMakers<T>
     */
    use AgentRestartResolverMakers;

    /**
     * The AgentRestart records named all.
     *
     * @return ScopedRecords<AgentRestart, AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart>, AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart>, AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart>, AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart>>
     */
    public static function all(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The AgentRestart records named openOfAgent.
     *
     * @return ScopedRecords<AgentRestart, AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart>, AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart>, AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart>, AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart>>
     */
    public static function openOfAgent(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId)->open());
    }
}
