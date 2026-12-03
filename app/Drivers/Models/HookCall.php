<?php

declare(strict_types=1);

namespace App\Drivers\Models;

use App\Drivers\Events\HookCallRecorded;
use App\Drivers\Hooks\Resources\HookCallResource;
use App\Drivers\Support\Storage\Data\RecordedReply;
use App\Drivers\Support\Storage\Data\RecordedSteps;
use App\Drivers\Support\Storage\RecordedReplyCast;
use App\Drivers\Support\Storage\RecordedStepsCast;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\States\Data\StackTarget;
use App\Support\Eloquent\AgentSessionScope;
use App\Support\Eloquent\JournalModel;
use App\Support\Inputs\Dtos\HookIdentity;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property string $event_id
 * @property string $input_digest
 * @property RecordedReply $answer
 * @property RecordedSteps $steps
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class HookCall extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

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

    // ----------[ Mutations ]----------

    /**
     * The hook call keeps which agent's hook it answered, with its answer and the steps that made it.
     */
    public function recordFor(HookIdentity $hook, RecordedReply $reply, RecordedSteps $steps): void
    {
        $this->agent_id = $hook->agentId;
        $this->session_id = $hook->sessionId;
        $this->event_id = $hook->hookId;
        $this->input_digest = $hook->inputDigest;
        $this->answer = $reply;
        $this->steps = $steps;
        $this->saveAndAssert();
        $this->raise(new HookCallRecorded($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this recorded call is the same call as the identity: the same id with the same input.
     */
    public function isSameCallAs(HookIdentity $hook): bool
    {
        return $this->event_id === $hook->hookId && hash_equals($this->input_digest, $hook->inputDigest);
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): HookCallResource
    {
        return HookCallResource::from($this);
    }

    // ----------[ Queries ]----------

    /**
     * When the session's driver last called a hook, none before its first.
     */
    public static function resolveLastAtOf(string $sessionId): CarbonImmutable|null
    {
        $last = self::query()->acrossEveryAgent()->forSession($sessionId)->max('created_at');

        if ($last === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $last);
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
        $query->acrossEveryAgent()
            ->where('created_at', '<', $cutoff)
            ->whereNotExists(fn (QueryBuilder $held) => $held->selectRaw('1')
                ->from('agent_stacks')
                ->whereColumn('agent_stacks.agent_id', 'hook_calls.agent_id')
                ->whereColumn('agent_stacks.session_id', 'hook_calls.session_id')
                ->whereNotNull('agent_stacks.held_at'));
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
}
