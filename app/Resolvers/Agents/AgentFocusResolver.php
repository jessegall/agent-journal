<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentFocus;
use App\Resolvers\Agents\Generated\AgentFocusResolverMakers;
use App\Resolvers\Contracts\SubjectResolver;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\Contracts\CollectionResolver;
use App\Support\Resolver\Contracts\OptionResolver;
use App\Support\Resolver\Contracts\PaginatorResolver;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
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
 * @implements SubjectResolver<AgentFocus>
 *
 * @method static AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus> oneById(string $id)
 * @method static AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus> optionalById(string $id)
 * @method static AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus> manyById(string ...$ids)
 * @method static AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus> pageById(RecordPage $page, string ...$ids)
 * @method static ScopedRecordSelection<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>> forAgent(string $agentId)
 * @method static ScopedRecordSelection<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>> onRecords(list<RecordIdentity> $records)
 */
class AgentFocusResolver extends ModelResolver implements SubjectResolver
{
    /**
     * @use AgentFocusResolverMakers<T>
     */
    use AgentFocusResolverMakers;

    /**
     * The agent's focus, locked; none before its first.
     *
     * @return ScopedRecordSelection<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>>
     */
    protected static function scopeForAgent(string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }

    /**
     * The focuses on these records, one at most for each.
     *
     * @param  list<RecordIdentity>  $records
     * @return ScopedRecordSelection<AgentFocus, AgentFocusResolver<AgentFocus> & RecordResolver<AgentFocus>, AgentFocusResolver<Option<AgentFocus>> & OptionResolver<AgentFocus>, AgentFocusResolver<Collection<int, AgentFocus>> & CollectionResolver<AgentFocus>, AgentFocusResolver<LengthAwarePaginator<int, AgentFocus>> & PaginatorResolver<AgentFocus>>
     */
    protected static function scopeOnRecords(array $records): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecords($records)->limit(count($records)));
    }
}
