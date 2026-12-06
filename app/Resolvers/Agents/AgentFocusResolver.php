<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentFocus;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentFocus records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentFocus>
 *
 * @method AgentFocusResolver one(string $id)
 * @method AgentFocusResolver option(string $id)
 * @method AgentFocusResolver collection(string ...$ids)
 * @method AgentFocusResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection forAgent(string $agentId)
 * @method ScopedRecordSelection onRecords(list $records)
 */
class AgentFocusResolver extends ModelResolver
{
    /**
     * @return class-string<AgentFocus>
     */
    public static function modelClass(): string
    {
        return AgentFocus::class;
    }

    /**
     * The agent's focus, locked; none before its first.
     *
     * @return ScopedRecordSelection<AgentFocus>
     */
    protected static function scopeForAgent(string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }

    /**
     * The focuses on these records, one at most for each.
     *
     * @param  list<RecordIdentity>  $records
     * @return ScopedRecordSelection<AgentFocus>
     */
    protected static function scopeOnRecords(array $records): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->onRecords($records)->limit(count($records)));
    }
}
