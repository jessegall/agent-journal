<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\Agent;
use App\Agents\Models\AgentRestart;
use App\Resolvers\Agents\Generated\AgentRestartResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecords;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentRestart records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones are in AgentRestartResolverMakers, which make:resolver rewrites.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T>
 *
 * @implements SubjectResolver<AgentRestart>
 *
 * @method static AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart> oneById(string $id)
 * @method static AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart> optionalById(string $id)
 * @method static AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart> manyById(string ...$ids)
 * @method static AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecords<AgentRestart, AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart>, AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart>, AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart>, AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart>> all(string $id)
 * @method static ScopedRecords<AgentRestart, AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart>, AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart>, AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart>, AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart>> openOfAgent(string $agentId)
 * @method static AgentRestartResolver<AgentRestart> lockedForSettlement(string $id)
 * @method static AgentRestartResolver<array<string, AgentRestart>> openOfAgents(list<string> $ids)
 * @method static AgentRestartResolver<bool> isKilledTurn(string $turnId)
 */
class AgentRestartResolver extends ModelResolver implements SubjectResolver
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
    protected static function scopeAll(string $id): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->whereKey($id));
    }

    /**
     * The AgentRestart records named openOfAgent.
     *
     * @return ScopedRecords<AgentRestart, AgentRestartResolver<AgentRestart> & RecordResolver<AgentRestart>, AgentRestartResolver<Option<AgentRestart>> & OptionResolver<AgentRestart>, AgentRestartResolver<Collection<int, AgentRestart>> & CollectionResolver<AgentRestart>, AgentRestartResolver<LengthAwarePaginator<int, AgentRestart>> & PaginatorResolver<AgentRestart>>
     */
    protected static function scopeOpenOfAgent(string $agentId): ScopedRecords
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId)->open());
    }

    /**
     * The restart and its agent, both locked, for settling the restart.
     *
     * @return AgentRestartResolver<AgentRestart>
     */
    protected static function scopeLockedForSettlement(string $id): self
    {
        return new self(static fn (JournalBuilder $query) => self::readLockedForSettlement($query, $id));
    }

    /**
     * @param  JournalBuilder<AgentRestart>  $query
     */
    private static function readLockedForSettlement(JournalBuilder $query, string $id): AgentRestart
    {
        $restart = $query->findOrFail($id);
        Agent::locked()->findOrFail($restart->agent_id);

        return AgentRestart::locked()->findOrFail($id);
    }

    /**
     * The open restart of each agent, by agent id.
     *
     * @param  list<string>  $ids
     * @return AgentRestartResolver<array<string, AgentRestart>>
     */
    protected static function scopeOpenOfAgents(array $ids): self
    {
        return new self(static fn (JournalBuilder $query) => self::readOpenOfAgents($query, $ids));
    }

    /**
     * @param  JournalBuilder<AgentRestart>  $query
     * @param  list<string>  $ids
     * @return array<string, AgentRestart>
     */
    private static function readOpenOfAgents(JournalBuilder $query, array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return $query->ofAgents($ids)->open()->limit(count($ids))->get()->keyBy('agent_id')->all();
    }

    /**
     * Whether the run of this turn was ended for a restart, so its end is an interruption, not a failure.
     *
     * @return AgentRestartResolver<bool>
     */
    protected static function scopeIsKilledTurn(string $turnId): self
    {
        return new self(static fn (JournalBuilder $query) => self::readIsKilledTurn($query, $turnId));
    }

    /**
     * @param  JournalBuilder<AgentRestart>  $query
     */
    private static function readIsKilledTurn(JournalBuilder $query, string $turnId): bool
    {
        return $query->killedIn($turnId)->exists();
    }
}
