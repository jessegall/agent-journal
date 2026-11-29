<?php

declare(strict_types=1);

namespace App\Models\Drivers;

use App\Agents\Drivers\Enums\RetriedAction;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Events\Sessions\RetryAttemptClaimed;
use App\Events\Sessions\RetryAttemptScheduled;
use App\Events\Sessions\RetryAttemptSettled;
use App\Models\Agents\AgentRuntime;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Values\RetrySchedule;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

/**
 * One automatic retry of a failed action, as transport evidence: when it is due, when it ran and how it ended. An
 * outcome only moves forward from pending; a settled row is never rewritten.
 *
 * @property string $id
 * @property string|null $agent_runtime_id
 * @property string|null $driver_request_id
 * @property string|null $host_process_id
 * @property RetriedAction $action
 * @property int|null $attempt_version
 * @property int $retry
 * @property int $wait_seconds
 * @property string $failure
 * @property string|null $evidence
 * @property CarbonImmutable $retry_at
 * @property CarbonImmutable|null $ran_at
 * @property RetryOutcome|null $outcome
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 */
final class RetryAttempt extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;

    /**
     * The most pending attempts one runtime holds at once: one series per action and request.
     */
    private const int PENDING_OF_RUNTIME_LIMIT = 100;

    protected function casts(): array
    {
        return [
            'action' => RetriedAction::class,
            'retry_at' => 'immutable_datetime',
            'ran_at' => 'immutable_datetime',
            'outcome' => RetryOutcome::class,
        ];
    }

    // ----------[ Constructors ]----------

    /** Keeps the attempt and the point at which it can be tried, and notifies its listeners that it waits. */
    public static function create(
        string|null $runtimeId,
        RetriedAction $action,
        int $retry,
        string $failure,
        CarbonImmutable $now,
        string|null $requestId = null,
        int|null $version = null,
        string|null $processId = null,
    ): self {
        $attempt = new self();
        $attempt->agent_runtime_id = $runtimeId;
        $attempt->driver_request_id = $requestId;
        $attempt->attempt_version = $version;
        $attempt->host_process_id = $processId;
        $attempt->action = $action;
        $attempt->retry = $retry;
        $attempt->wait_seconds = RetrySchedule::waitBefore($retry);
        $attempt->failure = $failure;
        $attempt->retry_at = $now->addSeconds($attempt->wait_seconds);
        $attempt->saveAndAssert();
        $attempt->raise(new RetryAttemptScheduled($attempt->id, $attempt->sessionId()));

        return $attempt;
    }

    // ----------[ Mutations ]----------

    /**
     * Keeps the result of a pending attempt and any evidence its handler supplied, and says whether it settled it; a
     * row already settled is left as it is. Run under the caller's transaction, which holds the row's lock.
     */
    public function settle(RetryOutcome $outcome, string|null $evidence = null): bool
    {
        if ($this->outcome !== null || ! self::isPendingLocked($this->id)) {
            $this->refresh();

            return false;
        }

        $this->outcome = $outcome;
        $this->evidence = $evidence;
        $this->saveAndAssert();
        $this->raise(new RetryAttemptSettled($this->id, $outcome, $this->sessionId()));

        return true;
    }

    /**
     * Takes the attempt for this caller when it is due and nobody ran it yet, marking when it ran; another caller that
     * asks after gets false. Run under the caller's transaction, which holds the row's lock.
     */
    public function claimDue(CarbonImmutable $now): bool
    {
        if (! self::isDueLocked($this->id, $now)) {
            $this->refresh();

            return false;
        }

        $this->ran_at = $now;
        $this->saveAndAssert();
        $this->raise(new RetryAttemptClaimed($this->id, $this->sessionId()));

        return true;
    }

    /**
     * The session of the attempt's runtime; none for retried work with no runtime.
     */
    public function sessionId(): string|null
    {
        if ($this->agent_runtime_id === null) {
            return null;
        }

        return AgentRuntime::resolveSessionOf($this->agent_runtime_id);
    }

    // ----------[ Queries ]----------

    /**
     * Whether the attempt is still pending, locking its row when it is.
     */
    public static function isPendingLocked(string $id): bool
    {
        return self::query()->whereKey($id)->pending()->lockForUpdate()->exists();
    }

    /**
     * Whether the attempt is due at that time and nobody ran it yet, locking its row when it is.
     */
    public static function isDueLocked(string $id, CarbonImmutable $now): bool
    {
        return self::query()->whereKey($id)->due($now)->lockForUpdate()->exists();
    }

    /**
     * The pending turn request or turn-open attempt of the request's current version; none when that version has none or it is
     * settled. A worker's report retries of the request are a series of their own.
     */
    public static function findForVersion(DriverRequest $request): self|null
    {
        if ($request->attempt_version === 0) {
            return null;
        }

        return self::query()
            ->ofRequest($request)
            ->atVersion($request->attempt_version)
            ->ofActions([RetriedAction::RequestTurn, RetriedAction::TurnOpen])
            ->pending()
            ->first();
    }

    /**
     * The turn request and turn-open attempts of these requests, newest first, at most the limit.
     *
     * @param  Collection<int, DriverRequest>  $requests
     * @return list<self>
     */
    public static function findOfRequests(Collection $requests, int $limit): array
    {
        return array_values(self::query()
            ->ofRequests($requests)
            ->ofActions([RetriedAction::RequestTurn, RetriedAction::TurnOpen])
            ->newestRecordedFirst()
            ->limit($limit)
            ->get()
            ->all());
    }

    /**
     * The due attempts the sweep runs, of the actions given: the oldest of each runtime, oldest first, at most the
     * limit, ranked per runtime before the limit so a runtime with many rows never starves another.
     *
     * @param  list<RetriedAction>  $actions
     * @return list<self>
     */
    public static function findFirstDueOfRuntimes(CarbonImmutable $now, array $actions, int $limit): array
    {
        $ranked = self::query()->select('*')
            ->selectRaw('row_number() over (partition by agent_runtime_id order by retry_at, id) as runtime_rank')
            ->due($now)
            ->ofActions($actions)
            ->withRuntime();

        $attempts = self::query()->fromSub($ranked, 'retry_attempts')
            ->earliestOfItsRuntime()
            ->oldestDueFirst()
            ->limit($limit)
            ->get();

        return array_values($attempts->all());
    }

    /**
     * The runtime's attempts not settled yet.
     *
     * @return list<self>
     */
    public static function findPendingOfRuntime(string $runtimeId): array
    {
        return array_values(self::query()
            ->ofRuntime($runtimeId)
            ->pending()
            ->limit(self::PENDING_OF_RUNTIME_LIMIT)
            ->lockForUpdate()
            ->get()
            ->all());
    }

    /**
     * Whether a Continue retry of the runtime waits to be run.
     */
    public static function hasWaitingContinueOf(string $runtimeId): bool
    {
        return self::query()->continueOf($runtimeId)->notRunYet()->lockForUpdate()->exists();
    }

    /**
     * The Continue retry of the runtime that ran and has no outcome yet: the one a failed continuation follows.
     */
    public static function findRunContinueOf(string $runtimeId): self|null
    {
        return self::query()->continueOf($runtimeId)->hasRun()->newestRecordedFirst()->lockForUpdate()
            ->first();
    }

    // ----------[ Scopes ]----------

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function withRuntime(Builder $query): void
    {
        $query->whereNotNull('agent_runtime_id');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function ofRuntime(Builder $query, string $runtimeId): void
    {
        $query->where('agent_runtime_id', $runtimeId);
    }

    /**
     * The rows ranked first of their runtime by a runtime_rank column the query ranked them by.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function earliestOfItsRuntime(Builder $query): void
    {
        $query->where('runtime_rank', 1);
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function oldestDueFirst(Builder $query): void
    {
        $query->orderBy('retry_at');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function notRunYet(Builder $query): void
    {
        $query->whereNull('ran_at');
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function hasRun(Builder $query): void
    {
        $query->whereNotNull('ran_at');
    }

    /** @param Builder<self> $query */
    #[Scope]
    protected function ofSession(Builder $query, string $sessionId): void
    {
        $query->whereIn('agent_runtime_id', AgentRuntime::query()->ofSessions([$sessionId])->runtimeIds());
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function ofRequest(Builder $query, DriverRequest $request): void
    {
        $query->where('driver_request_id', $request->id);
    }

    /**
     * @param  Builder<self>  $query
     * @param  Collection<int, DriverRequest>  $requests
     */
    #[Scope]
    protected function ofRequests(Builder $query, Collection $requests): void
    {
        $query->whereIn('driver_request_id', $requests->modelKeys());
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function atVersion(Builder $query, int $version): void
    {
        $query->where('attempt_version', $version);
    }

    /**
     * The pending Continue retries of the runtime.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function continueOf(Builder $query, string $runtimeId): void
    {
        $query->where('agent_runtime_id', $runtimeId)->where('action', RetriedAction::Continue)->pending();
    }

    /**
     * The attempts of these actions.
     *
     * @param  Builder<self>  $query
     * @param  list<RetriedAction>  $actions
     */
    #[Scope]
    protected function ofActions(Builder $query, array $actions): void
    {
        $query->whereIn('action', $actions);
    }

    /**
     * The attempts not settled yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('outcome');
    }

    /**
     * The pending attempts whose time has come and that nobody ran yet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function due(Builder $query, CarbonImmutable $now): void
    {
        $query->pending()->whereNull('ran_at')->where('retry_at', '<=', $now);
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function newestRecordedFirst(Builder $query): void
    {
        $query->latest('created_at');
    }
}
