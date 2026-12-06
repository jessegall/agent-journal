<?php

declare(strict_types=1);

namespace App\Resolvers\Agents;

use App\Agents\Models\AgentRunningTool;
use App\Support\Eloquent\JournalBuilder;
use App\Support\Resolver\ModelResolver;
use App\Support\Resolver\RecordPage;
use App\Support\Resolver\ScopedRecordSelection;
use Illuminate\Support\Collection;
use PhpOption\Option;

/**
 * The AgentRunningTool records a caller may read: every method reads within them. Its own makers go here; the standard
 * ones stand on ModelResolver.
 *
 * @template T = mixed
 *
 * @extends ModelResolver<T, AgentRunningTool>
 *
 * @method AgentRunningToolResolver one(string $id)
 * @method AgentRunningToolResolver option(string $id)
 * @method AgentRunningToolResolver collection(string ...$ids)
 * @method AgentRunningToolResolver paginator(RecordPage $page, string ...$ids)
 * @method ScopedRecordSelection shownFor(string $agentId)
 */
class AgentRunningToolResolver extends ModelResolver
{
    /**
     * @return class-string<AgentRunningTool>
     */
    public static function modelClass(): string
    {
        return AgentRunningTool::class;
    }

    /**
     * The agent's running-tool row; none before its first tool call.
     *
     * @return ScopedRecordSelection<AgentRunningTool>
     */
    protected static function scopeShownFor(string $agentId): ScopedRecordSelection
    {
        return self::withScope(static fn (JournalBuilder $query) => $query->ofAgent($agentId));
    }
}
