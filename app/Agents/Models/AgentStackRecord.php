<?php

declare(strict_types=1);

namespace App\Agents\Models;

use App\Actors\ActorReference;
use App\Agents\Enums\StackStatus;
use App\Agents\Events\AgentStackClosed;
use App\Agents\Events\AgentStackFramesSaved;
use App\Agents\Events\AgentStackHeldForInvestigation;
use App\Agents\Events\AgentStackStarted;
use App\Agents\Exceptions\StackAlreadyClosed;
use App\Agents\Exceptions\StackMissing;
use App\Agents\Resources\AgentStackRecordResource;
use App\Agents\Storage\Data\StoredFrames;
use App\Agents\Storage\FrameRecordsCast;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Sessions\Enums\SessionStatus;
use App\States\Data\StackTarget;
use App\Support\Concerns\OrdersById;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\AgentSessionScope;
use App\Support\Eloquent\JournalModel;
use App\Support\Storage\FrameRecords;
use App\Support\Ticks\TickingTypes;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * @property string $id
 * @property string $agent_id
 * @property string $session_id
 * @property int $version
 * @property FrameRecords $frames
 * @property StackStatus $status
 * @property bool $has_ticking_frames
 * @property CarbonImmutable|null $closed_at
 * @property CarbonImmutable|null $held_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $target
 *
 * @mixin \Eloquent
 */
final class AgentStackRecord extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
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
     * Inserts the stack of the target unless one exists, and answers whether this insert won; a racing insert is
     * skipped by the database, never raised.
     */
    public static function create(StackTarget $target, FrameRecords $frames, TickingTypes $ticking): bool
    {
        $record = new self();

        $record->setRawAttributes([
            'id' => $record->newUniqueId(),
            'agent_id' => $target->agentId,
            'session_id' => $target->sessionId,
            'version' => 1,
            'frames' => StoredFrames::fromFrameRecords($frames)->toJson(),
            'status' => StackStatus::Active->value,
            'has_ticking_frames' => $frames->holdTicking($ticking),
        ]);

        return $record->insertIfAbsent();
    }

    // ----------[ Mutations ]----------

    /**
     * The stack begins for the agent's session with its first frames, at version 1.
     */
    public function startFor(StackTarget $target, FrameRecords $frames, TickingTypes $ticking): void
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
     * Keeps this stack and its hook calls past their retention, for an investigation.
     */
    public function holdForInvestigation(CarbonImmutable $time): void
    {
        $this->held_at = $time;
        $this->saveAndAssert();
        $this->raise(new AgentStackHeldForInvestigation($this->id));
    }

    /**
     * The stack keeps the frames given and counts one version more.
     */
    public function saveFrames(FrameRecords $frames, TickingTypes $ticking): void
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
     * Whether the stack is still open for its session.
     */
    public function isActive(): bool
    {
        return $this->status === StackStatus::Active;
    }

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): AgentStackRecordResource
    {
        return AgentStackRecordResource::from($this);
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
    private function assertOpen(StackTarget $target): void
    {
        if (! $this->isActive()) {
            throw StackAlreadyClosed::forTarget($target->description());
        }
    }

    // ----------[ Queries ]----------

    /**
     * The active stack of the target as the caller may read it, unlocked; none when it is missing or closed.
     *
     * @return Option<self>
     */
    public static function findActiveFor(StackTarget $target): Option
    {
        $record = self::query()->forTarget($target)->first();

        if ($record !== null && $record->isActive()) {
            return new Some($record);
        }

        return None::create();
    }

    /**
     * The active stack of a target the caller was authorized for, unlocked; none when it is missing or closed.
     *
     * @return Option<self>
     */
    public static function findActiveAuthorizedFor(StackTarget $target): Option
    {
        $record = self::query()->authorizedFor($target)->first();

        if ($record !== null && $record->isActive()) {
            return new Some($record);
        }

        return None::create();
    }

    /**
     * @return Option<self>
     */
    public static function findLockedActiveAuthorizedFor(StackTarget $target): Option
    {
        $record = self::query()->authorizedFor($target)->lockForUpdate()->first();

        if ($record !== null && $record->isActive()) {
            return new Some($record);
        }

        return None::create();
    }

    /**
     * The active stack of the target, locked for this transaction.
     */
    public static function findLockedFor(StackTarget $target): self
    {
        $record = self::query()
            ->forTarget($target)
            ->lockForUpdate()
            ->firstOr(StackMissing::throwing()->forTarget($target->description()));

        $record->assertOpen($target);

        return $record;
    }

    /**
     * The target's stack as the given query finds it, open or closed, locked for this transaction: a closed stack is
     * history, kept as it is, while a missing one is refused.
     *
     * @param  Builder<self>  $query
     */
    public static function findLockedKeptFor(Builder $query, StackTarget $target): self
    {
        return $query->lockForUpdate()->firstOr(StackMissing::throwing()->forTarget($target->description()));
    }

    /**
     * The active stack of a target the caller was authorized for (its start, or a user acting on it), read through
     * the explicit authorized query and locked.
     */
    public static function findLockedAuthorizedFor(StackTarget $target): self
    {
        $record = self::query()
            ->authorizedFor($target)
            ->lockForUpdate()
            ->firstOr(StackMissing::throwing()->forTarget($target->description()));

        $record->assertOpen($target);

        return $record;
    }

    /**
     * @param  list<string>  $sessions
     * @return list<self>
     */
    public static function findLockedActiveOf(ActorReference $actor, array $sessions): array
    {
        if ($sessions === []) {
            return [];
        }

        $stacks = self::query()->historyOf($actor)->ofSessions($sessions)
            ->inStatus(StackStatus::Active)
            ->inSessionOrder()->lockForUpdate()->get();

        return array_values($stacks->all());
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
     * The active stacks of these sessions that hold a frame of the state type, live or finished: the stacks worth
     * restoring to see whether that frame is still live.
     *
     * @param  list<string>  $ids
     * @return list<self>
     */
    public static function findActiveOfSessionsHolding(array $ids, string $typeKey): array
    {
        $stacks = self::query()->withoutGlobalScope(AgentSessionScope::class)
            ->ofSessions($ids)
            ->inStatus(StackStatus::Active)
            ->limit(max(count($ids), 1))
            ->get()
            ->filter(fn (self $record) => $record->frames->holdAnyOf([$typeKey]));

        return array_values($stacks->all());
    }

    /**
     * The targets of every active stack whose session runs and that holds a frame of one of the state types, of any
     * agent: the stacks a fact reaches because one of their states listens for it.
     *
     * @param  list<string>  $typeKeys
     * @return list<StackTarget>
     */
    public static function targetsHolding(array $typeKeys): array
    {
        $targets = [];

        self::query()->runningOpen()->chunkById(100, function ($records) use ($typeKeys, &$targets): void {
            foreach ($records as $record) {
                if ($record->frames->holdAnyOf($typeKeys)) {
                    $targets[] = $record->target;
                }
            }
        });

        return $targets;
    }

    /**
     * The targets of every active stack whose session runs and whose bottom is not of the state type, of any agent:
     * the stacks a change of the bottom state leaves to rebuild.
     *
     * @return list<StackTarget>
     */
    public static function targetsWithBottomOtherThan(string $typeKey): array
    {
        $targets = [];

        self::query()->runningOpen()->chunkById(100, function ($records) use ($typeKey, &$targets): void {
            foreach ($records as $record) {
                if (! $record->frames->hasBottomOf($typeKey)) {
                    $targets[] = $record->target;
                }
            }
        });

        return $targets;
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
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function heldForOuterHookCall(Builder $query): void
    {
        $query->select('id')
            ->whereColumn('agent_stacks.agent_id', 'hook_calls.agent_id')
            ->whereColumn('agent_stacks.session_id', 'hook_calls.session_id')
            ->whereNotNull('agent_stacks.held_at');
    }
}
