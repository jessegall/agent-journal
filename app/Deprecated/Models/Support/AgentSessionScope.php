<?php

declare(strict_types=1);

namespace App\Deprecated\Models\Support;

use App\Deprecated\Actors\Contracts\ActorVisibility;
use App\Agents\AgentContext;
use Closure;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Limits a Hooks model to the agent and session of the current request; the system or the engine acting sees none.
 * It asks for the context on every query, so a worker that serves many requests never keeps an earlier request's
 * agent.
 *
 * @implements Scope<Model>
 *
 * @deprecated
 */
final readonly class AgentSessionScope implements Scope
{
    /**
     * @param  Closure(): ActorVisibility  $visibility
     * @param  Closure(): AgentContext  $currentContext
     */
    public function __construct(private Closure $visibility, private Closure $currentContext) {}

    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        ($this->visibility)()->ownedRecords($builder, fn (Builder $query) => $this->ownedByCurrentSession($model, $query));
    }

    /**
     * @param  Builder<covariant Model>  $query
     */
    private function ownedByCurrentSession(Model $model, Builder $query): void
    {
        $context = ($this->currentContext)();

        $query->where($model->qualifyColumn('agent_id'), $context->agentId)
            ->where($model->qualifyColumn('session_id'), $context->sessionId);
    }
}
