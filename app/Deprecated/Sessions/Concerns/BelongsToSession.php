<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Concerns;

use App\Agents\Models\AgentSession;
use App\Deprecated\Sessions\Contracts\SessionRecord;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Gives a model that keeps its session in session_id the session it belongs to and the predicate that keeps the
 * records of one session.
 *
 * @phpstan-require-implements SessionRecord
 *
 * @deprecated
 */
trait BelongsToSession
{
    /**
     * The session the record belongs to.
     *
     * @return BelongsTo<AgentSession, $this>
     */
    public function session(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }

    /**
     * The records of the session.
     *
     * @param  Builder<static>  $query
     */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }
}
