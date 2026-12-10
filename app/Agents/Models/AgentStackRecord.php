<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Agents\Enums\StackStatus;
use App\Agents\Events\AgentStackClosed;
use App\Agents\Events\AgentStackFramesSaved;
use App\Agents\Events\AgentStackStarted;
use App\Agents\Exceptions\StackAlreadyClosed;
use App\Agents\Models\Concerns\Api\AgentStackRecordRelationApi;
use App\Agents\Resources\AgentStackRecordResource;
use App\Agents\Storage\Data\StoredFrameList;
use App\Agents\Storage\FrameRecordsCast;
use App\Drivers\Models\HookCall;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\Accessor;
use App\Models\Support\AgentSessionScope;
use App\Models\Support\Attributes\ResolverNarrowing;
use App\Models\Support\Contracts\Prunable;
use App\Models\Support\Contracts\RootModel;
use App\Models\Support\JournalBuilder;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sessions\Enums\SessionStatus;
use App\States\Data\StackTarget;
use App\Support\Concerns\OrdersById;
use App\Support\Storage\FrameRecordList;
use App\Support\Ticks\TickingTypeList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property int $version
 * @property FrameRecordList $frames
 * @property StackStatus $status
 * @property bool $has_ticking_frames
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $held_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, EngineFrameTime> $engineFrameTimes
 * @property-read int|null $engine_frame_times_count
 * @property-read Collection<int, HookCall> $hookCalls
 * @property-read int|null $hook_calls_count
 * @property-read StackMeasurementLog|null $measurementLog
 * @property-read RecordMetadata $record_metadata
 * @property-read StackTarget $target
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class AgentStackRecord extends JournalModel implements Prunable, RootModel
{
    use AgentStackRecordRelationApi;
    use Linkable;
    use MassPrunable;
    use OrdersById;

    protected $table = 'agent_stacks';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'frames' => FrameRecordsCast::class,
            'status' => StackStatus::class,
            'has_ticking_frames' => 'boolean',
            'closed_at' => 'immutable_datetime',
            'held_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Makes the stack of the target. The caller has asked, under its lock, that the target has none yet.
     */
    public static function create(StackTarget $target, FrameRecordList $frames, TickingTypeList $ticking): self
    {
        $record = new self();

        $record->setRawAttributes([
            'id' => $record->newUniqueId(),
            'agent_id' => $target->agentId,
            'session_id' => $target->sessionId,
            'version' => 1,
            'frames' => StoredFrameList::fromFrameRecords($frames)->toJson(),
            'status' => StackStatus::Active->value,
            'has_ticking_frames' => $frames->holdTicking($ticking),
        ]);

        $record->saveAndAssert();

        return $record;
    }

    // ----------[ Mutations ]----------

    /**
     * The stack begins for the agent's session with its first frames, at version 1.
     */
    public function startFor(StackTarget $target, FrameRecordList $frames, TickingTypeList $ticking): void
    {
        $this->agent_id = $target->agentId;
        $this->session_id = $target->sessionId;
        $this->version = 1;
        $this->frames = $frames;
        $this->has_ticking_frames = $frames->holdTicking($ticking);
        $this->status = StackStatus::Active;
        $this->saveAndAssert();
        $this->raise(new AgentStackStarted($this->id));
    }

    /**
     * The stack keeps the frames given and counts one version more.
     */
    public function saveFrames(FrameRecordList $frames, TickingTypeList $ticking): void
    {
        $this->frames = $frames;
        $this->has_ticking_frames = $frames->holdTicking($ticking);
        $this->version++;
        $this->saveAndAssert();
        $this->raise(new AgentStackFramesSaved($this->id));
    }

    /**
     * The stack is closed at the time given; no frame is pushed on it again.
     */
    public function closeAt(CarbonImmutable $time): void
    {
        $this->status = StackStatus::Closed;
        $this->closed_at = $time;
        $this->saveAndAssert();
        $this->raise(new AgentStackClosed($this->id));
    }

    /**
     * Whether this is the stack of the target's agent and session.
     */
    public function isFor(StackTarget $target): bool
    {
        return $this->agent_id === $target->agentId && $this->session_id === $target->sessionId;
    }

    /**
     * Whether the stack is still open for its session.
     */
    public function isActive(): bool
    {
        return $this->status === StackStatus::Active;
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentStackRecordResource
    {
        return AgentStackRecordResource::from($this);
    }

    /**
     * When each of the stack's frames settled, by frame id.
     *
     * @return array<string, CarbonImmutable>
     */
    public function frameSettlements(): array
    {
        return $this->engineFrameTimes->mapWithKeys(static fn (EngineFrameTime $time) => [$time->frame_id => $time->settled_at])->all();
    }

    /**
     * The call recorded under this hook id in the stack's session; none before it was recorded.
     *
     * @return Option<HookCall>
     */
    public function recordedHookCall(string $hookId): Option
    {
        $call = $this->hookCalls()->forHookId($hookId)->first();

        return Option::fromValue($call);
    }

    // ----------[ Accessors ]----------

    /**
     * The agent and session whose stack this is.
     *
     * @return Attribute<StackTarget, never>
     */
    protected function target(): Attribute
    {
        return Accessor::get(fn () => new StackTarget($this->agent_id, $this->session_id));
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a stack that is already closed.
     *
     * @throws StackAlreadyClosed
     */
    public function assertOpen(StackTarget $target): void
    {
        if (! $this->isActive()) {
            throw StackAlreadyClosed::forTarget($target->description());
        }
    }

    // ----------[ Scopes ]----------

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function historyOf(Builder $query, ActorReference $actor): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class)->where('agent_id', $actor->id);
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forTarget(Builder $query, StackTarget $target): void
    {
        $query->where('agent_id', $target->agentId)->where('session_id', $target->sessionId);
    }

    /**
     * The next batch of ticking open stacks, oldest first, from this stack id on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function tickingOpenBatchFrom(Builder $query, string $stackId, int $limit): void
    {
        $query->tickingOpen()->fromKey($stackId)->oldestFirst()->limit($limit);
    }

    /**
     * The engine's read of every active stack that holds a ticking frame and whose session still runs, of any agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function tickingOpen(Builder $query): void
    {
        $query->runningOpen()->where('has_ticking_frames', true);
    }

    /**
     * Every active stack whose session still runs, of any agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function runningOpen(Builder $query): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class)
            ->where('status', StackStatus::Active->value)
            ->whereIn(
                'session_id',
                AgentSession::query()->keys()->withAnyStatus(SessionStatus::running()),
            );
    }

    /**
     * The active stacks of running sessions, of any agent, that hold a frame of one of the state types.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $typeKeys
     */
    #[Scope, ResolverNarrowing]
    protected function runningHoldingAnyOf(Builder $query, array $typeKeys): void
    {
        $query->runningOpen()->where(function (Builder $holding) use ($typeKeys): void {
            foreach ($typeKeys as $typeKey) {
                $holding->orWhereJsonContains('frames->frames', [['typeKey' => $typeKey]]);
            }
        });
    }

    /**
     * The administrator's read across every agent and session, which lifts the current-agent limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function acrossEveryAgent(Builder $query): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class);
    }

    /**
     * The administrator's read of closed stacks past their retention, across every agent; held stacks are left out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function prunableBefore(Builder $query, CarbonImmutable $cutoff): void
    {
        $query->acrossEveryAgent()
            ->where('status', StackStatus::Closed->value)
            ->where('closed_at', '<', $cutoff)
            ->whereNull('held_at');
    }

    /**
     * The explicit read of another agent or session's stack, for a caller the user authorized; it lifts the
     * current-agent limit.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function authorizedFor(Builder $query, StackTarget $target): void
    {
        $query->withoutGlobalScope(AgentSessionScope::class)->forTarget($target);
    }

    /**
     * The target agent's stacks of other sessions than the target's.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgentOutsideSession(Builder $query, StackTarget $target): void
    {
        $query->where('agent_id', $target->agentId)->where('session_id', '!=', $target->sessionId);
    }

    /**
     * The stacks in that status.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inStatus(Builder $query, StackStatus $status): void
    {
        $query->where('status', $status->value);
    }

    /**
     * The stacks closed last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function lastClosedFirst(Builder $query): void
    {
        $query->orderByDesc('closed_at');
    }

    /**
     * The stacks of the sessions.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $sessions
     */
    #[Scope]
    protected function ofSessions(Builder $query, array $sessions): void
    {
        $query->whereIn('session_id', $sessions);
    }

    /**
     * The stacks in the order of their session.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inSessionOrder(Builder $query): void
    {
        $query->orderBy('session_id');
    }

    /**
     * The rows whose key is the given one or comes after it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fromKey(Builder $query, string $id): void
    {
        $query->where('id', '>=', $id);
    }

    /**
     * The held stack of the agent session of the outer hook call.
     *
     * @param  JournalBuilder<self>  $query
     */
    #[Scope]
    protected function heldForOuterHookCall(JournalBuilder $query): void
    {
        $query->acrossEveryAgent()
            ->keys()
            ->whereColumn('agent_stacks.agent_id', 'hook_calls.agent_id')
            ->whereColumn('agent_stacks.session_id', 'hook_calls.session_id')
            ->whereNotNull('agent_stacks.held_at');
    }

    /**
     * The engine frame times of the record.
     *
     * @return HasMany<EngineFrameTime, $this>
     */
    public function engineFrameTimes(): HasMany
    {
        return $this->hasMany(EngineFrameTime::class, 'stack_id');
    }

    /**
     * The stack's measurement log; none before the engine first measured it.
     *
     * @return HasOne<StackMeasurementLog, $this>
     */
    public function measurementLog(): HasOne
    {
        return $this->hasOne(StackMeasurementLog::class, 'stack_id');
    }

    /**
     * The hook calls recorded in the stack's session.
     *
     * @return HasMany<HookCall, $this>
     */
    public function hookCalls(): HasMany
    {
        return $this->hasMany(HookCall::class, 'session_id', 'session_id');
    }

    /**
     * The closed stacks past the days the journal keeps them, held by no turn.
     *
     * @return Builder<self>
     */
    public function prunable(): Builder
    {
        $days = (int) config('journal.hooks.closed_stack_days');
        $cutoff = CarbonImmutable::now()->subDays($days);

        return self::query()->prunableBefore($cutoff);
    }
}
