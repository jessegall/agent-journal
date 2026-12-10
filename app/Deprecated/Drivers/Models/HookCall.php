<?php

declare(strict_types=1);

namespace App\Deprecated\Drivers\Models;

use App\Agents\Models\AgentStackRecord;
use App\Deprecated\Drivers\Events\HookCallRecorded;
use App\Deprecated\Drivers\Hooks\Resources\HookCallResource;
use App\Deprecated\Drivers\Support\Storage\Data\RecordedReply;
use App\Deprecated\Drivers\Support\Storage\Data\RecordedStepList;
use App\Deprecated\Drivers\Support\Storage\RecordedReplyCast;
use App\Deprecated\Drivers\Support\Storage\RecordedStepsCast;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\AgentSessionScope;
use App\Deprecated\Models\Support\Contracts\Prunable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\States\Data\StackTarget;
use App\Deprecated\Support\Inputs\Data\HookIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property string $event_id
 * @property string $input_digest
 * @property RecordedReply $answer
 * @property RecordedStepList $steps
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read AgentStackRecord $agentStackRecord
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class HookCall extends JournalModel implements Prunable
{
    use Linkable;
    use MassPrunable;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'answer' => RecordedReplyCast::class,
            'steps' => RecordedStepsCast::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Records which agent's hook the stack's session answered, with its answer and the steps that made it.
     */
    public static function create(
        AgentStackRecord $stack,
        HookIdentity $hook,
        RecordedReply $reply,
        RecordedStepList $steps,
    ): self {
        $call = new self();
        $call->session_id = $stack->session_id;
        $call->setHook($hook);
        $call->answer = $reply;
        $call->steps = $steps;
        $call->saveAndAssert();
        $call->raise(new HookCallRecorded($call->id));

        return $call;
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this recorded call is the same call as the identity: the same id with the same input.
     */
    public function isSameCallAs(HookIdentity $hook): bool
    {
        return $this->event_id === $hook->hookId && hash_equals($this->input_digest, $hook->inputDigest);
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): HookCallResource
    {
        return HookCallResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentStackRecord, $this>
     */
    public function agentStackRecord(): BelongsTo
    {
        return $this->belongsTo(AgentStackRecord::class, 'session_id', 'session_id');
    }

    // ----------[ Internals ]----------

    /**
     * Keeps which agent's hook the call answered and the input it was given.
     */
    private function setHook(HookIdentity $hook): void
    {
        $this->agent_id = $hook->agentId;
        $this->event_id = $hook->hookId;
        $this->input_digest = $hook->inputDigest;
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forHookId(Builder $query, string $hookId): void
    {
        $query->where('event_id', $hookId);
    }

    /**
     * The administrator's read across every agent and session, which lifts the current-agent limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function acrossEveryAgent(Builder $query): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class);
    }

    /**
     * The calls of one session.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forSession(Builder $query, string $sessionId): void
    {
        $query->where('session_id', $sessionId);
    }

    /**
     * The administrator's read of hook calls past their retention, across every agent; calls of a held stack are left
     * out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function prunableBefore(Builder $query, CarbonImmutable $cutoff): void
    {
        $heldStacks = AgentStackRecord::query()->heldForOuterHookCall();
        $query->acrossEveryAgent()->where('created_at', '<', $cutoff)->whereNotExists($heldStacks);
    }

    /**
     * The explicit read of another agent or session's hook calls, for a caller the user authorized; it lifts the
     * current-agent limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function authorizedFor(Builder $query, StackTarget $target): void
    {
        $query->acrossEveryAgent()
            ->where('agent_id', $target->agentId)
            ->where('session_id', $target->sessionId);
    }

    /**
     * The calls past the days the journal keeps them, which no held stack still needs.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = (int) config('journal.hooks.hook_call_days');
        $cutoff = CarbonImmutable::now()->subDays($days);

        return self::query()->prunableBefore($cutoff);
    }
}
