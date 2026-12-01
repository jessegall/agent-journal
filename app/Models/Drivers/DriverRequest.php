<?php

declare(strict_types=1);

namespace App\Models\Drivers;

use App\Agents\Data\DriverRequestStatus;
use App\Agents\Drivers\Enums\DriverOperation;
use App\Agents\Drivers\Enums\ExpectedTiming;
use App\Agents\Drivers\Enums\HostTurnRefusal;
use App\Agents\Drivers\Enums\PauseReason;
use App\Agents\Drivers\Enums\RequestOutcome;
use App\Agents\Drivers\Enums\RequestProgress;
use App\Agents\Drivers\Enums\RetryOutcome;
use App\Agents\Drivers\Values\ScriptGoal;
use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\OrdersByCreation;
use App\Events\Sessions\DriverRequestAccepted;
use App\Events\Sessions\DriverRequestApplied;
use App\Events\Sessions\DriverRequestAttemptStarted;
use App\Events\Sessions\DriverRequestCancelled;
use App\Events\Sessions\DriverRequestFailed;
use App\Events\Sessions\DriverRequestGivenBack;
use App\Events\Sessions\DriverRequestHeld;
use App\Events\Sessions\DriverRequestMarkedUnavailable;
use App\Events\Sessions\DriverRequestMarkedUncertain;
use App\Events\Sessions\DriverRequestPayloadForgotten;
use App\Events\Sessions\DriverRequestRefusalRecorded;
use App\Events\Sessions\DriverRequestRepaired;
use App\Events\Sessions\DriverRequestResolvedAsNotApplied;
use App\Events\Sessions\DriverRequestRetried;
use App\Events\Sessions\DriverRequestScriptProgressed;
use App\Events\Sessions\DriverRequestStaged;
use App\Events\Sessions\DriverRequestSuperseded;
use App\Events\Sessions\DriverRequestSuspectedDuplicate;
use App\Events\Sessions\DriverRequestTurnAcknowledged;
use App\Events\Sessions\DriverRequestTurnClaimed;
use App\Exceptions\NavigationRaiseRefused;
use App\Messages\Data\MessagePartData;
use App\Models\Agents\AgentRuntime;
use App\Models\Hosts\HostProcess;
use App\Models\Support\Accessor;
use App\Models\Support\JournalModel;
use App\Records\Contracts\ReadableModel;
use App\Sessions\InitialTurnRequestSettlement;
use App\Support\RuntimeStates;
use App\Values\ClaimedRequest;
use App\Values\DriverReceipt;
use App\Values\DriverRequestPayload;
use App\Values\NavigationRound;
use App\Values\ScriptParameter;
use App\Values\ScriptProgress;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Spatie\LaravelData\DataCollection;

/**
 * @property string $id
 * @property string $agent_runtime_id
 * @property int $sequence
 * @property DriverOperation $operation
 * @property string $idempotency_key
 * @property string $payload_digest
 * @property string|null $message
 * @property DataCollection<int, MessagePartData>|null $parts
 * @property string|null $model
 * @property string|null $effort
 * @property RequestProgress $progress
 * @property RequestOutcome|null $outcome
 * @property HostTurnRefusal|null $refusal_reason
 * @property bool $no_process_created
 * @property int|null $retried_from_version
 * @property string|null $possible_duplicate_of_id
 * @property ExpectedTiming $expected_timing
 * @property CarbonImmutable|null $expected_observed_at
 * @property string|null $actual_binding
 * @property int $attempt_version
 * @property int $turn_requested
 * @property int $turn_acknowledged
 * @property int|null $turn_claimed
 * @property CarbonImmutable|null $staged_at
 * @property CarbonImmutable|null $offer_after
 * @property string|null $script_id
 * @property int|null $script_version
 * @property int|null $script_step
 * @property array<string,string> $script_parameters
 * @property int|null $script_generation
 * @property string|null $script_evidence
 * @property string|null $navigation_request_id
 * @property NavigationRound|null $navigation_round
 * @property PauseReason $pause_reason
 * @property int $row_version
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read mixed $receipt
 * @property-read AgentRuntime|null $runtime
 * @property-read mixed $status
 *
 * @mixin \Eloquent
 */
final class DriverRequest extends JournalModel implements ReadableModel
{
    use BoundedReads;
    use Linkable;
    use OrdersByCreation;

    /**
     * The evidence a waiting retry keeps when its request is cancelled.
     */
    private const string CANCELLED = 'The request was cancelled.';

    /**
     * @return array<string, string>
     *
     * @column script_parameters array<string,string>
     */
    protected function casts(): array
    {
        return [
            'parts' => DataCollection::class.':'.MessagePartData::class,
            'script_parameters' => 'array',
            'navigation_round' => NavigationRound::class,
            'operation' => DriverOperation::class,
            'progress' => RequestProgress::class,
            'outcome' => RequestOutcome::class,
            'refusal_reason' => HostTurnRefusal::class,
            'no_process_created' => 'boolean',
            'expected_timing' => ExpectedTiming::class,
            'expected_observed_at' => 'immutable_datetime',
            'staged_at' => 'immutable_datetime',
            'offer_after' => 'immutable_datetime',
            'pause_reason' => PauseReason::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The next request of the runtime, for the operation and its payload, not accepted yet.
     */
    public static function create(
        AgentRuntime $runtime,
        DriverOperation $operation,
        string $idempotencyKey,
        DriverRequestPayload $envelope,
    ): self {
        $request = new self();
        $request->agent_runtime_id = $runtime->id;
        $request->sequence = self::resolveNextSequence($runtime);
        $request->operation = $operation;
        $request->idempotency_key = $idempotencyKey;
        $request->payload_digest = $envelope->digestFor($operation->value);
        $request->expected_timing = $runtime->activity->expectedTiming();
        $request->expected_observed_at = $runtime->last_observed_at;
        $request->carry($envelope);

        return $request;
    }

    // ----------[ Mutations ]----------

    /**
     * The host accepted the request, and it is held for nothing.
     */
    public function accept(): void
    {
        $this->moveTo(RequestProgress::Accepted);
        $this->pause_reason = PauseReason::None;
        $this->saveAndAssert();
        $this->raise(new DriverRequestAccepted($this->id));
    }

    /**
     * Records where the host's key script run stands: the step it confirmed, the screen generation it matched and
     * what it saw, never a key it typed.
     */
    public function recordScriptProgress(ScriptProgress $progress): void
    {
        $this->script_step = $progress->step;
        $this->script_generation = $progress->generation;
        $this->script_evidence = mb_substr($progress->evidence, 0, 500);
        $this->saveAndAssert();
        $this->raise(new DriverRequestScriptProgressed($this->id));
    }

    /**
     * Takes back a request its host could not start yet, such as a prompt the screen did not let in, to offer it
     * again from the time given.
     */
    public function releaseUntil(CarbonImmutable $offerAfter): void
    {
        $this->moveTo(RequestProgress::Accepted);
        $this->turn_claimed = null;
        $this->staged_at = null;
        $this->offer_after = $offerAfter;
        $this->saveAndAssert();
        $this->raise(new DriverRequestGivenBack($this->id));
    }

    /**
     * Hands the request to its host; a turn request keeps the watermark the host claims, so a later turn request stays pending.
     */
    public function stage(CarbonImmutable $at): void
    {
        $this->moveTo(RequestProgress::Staged);
        $this->turn_claimed = $this->turn_requested;
        $this->staged_at = $at;
        $this->offer_after = null;
        $this->saveAndAssert();
        $this->raise(new DriverRequestStaged($this->id));
    }

    /**
     * Marks the request as being carried out by attempt version $attempt, which later reports must match.
     */
    public function beginApplying(int $attempt): void
    {
        // A report of an attempt that arrives once the request ended, as from a resumed worker, leaves it ended.
        if ($this->progress->isFinal()) {
            return;
        }

        $this->moveTo(RequestProgress::Applying);
        $this->attempt_version = $attempt;
        $this->saveAndAssert();
        $this->raise(new DriverRequestAttemptStarted($this->id, $attempt));
    }

    /**
     * Ends the request as applied with its binding and outcome, or puts it back to pending when a turn was asked for
     * again while the claimed one ran, so the host claims it once more.
     */
    public function markApplied(string $actualBinding, RequestOutcome|null $outcome = null): void
    {
        if ($this->turn_claimed !== null && $this->turn_requested > $this->turn_claimed) {
            $this->acknowledgeTurnRequest($this->turn_claimed);
            // The next turn is a new attempt, so its opening on the host is an instruction of its own, never the
            // ended turn's again.
            $this->attempt_version++;
            $this->accept();

            return;
        }

        $this->moveTo(RequestProgress::Applied);
        $this->actual_binding = $actualBinding;
        $this->outcome = $outcome;
        $this->saveAndAssert();
        $this->raise(new DriverRequestApplied($this->id));
    }

    /**
     * A new attempt after proof that nothing ran, remembered by the row version it was made from.
     */
    public function retrySafely(): void
    {
        $this->retried_from_version = $this->row_version;
        $this->no_process_created = false;
        $this->retry();
    }

    /** Makes a fresh attempt available at the retained offer time. */
    public function retryAfter(CarbonImmutable $offerAfter): void
    {
        $this->offer_after = $offerAfter;
        $this->staged_at = null;
        $this->turn_claimed = null;
        $this->actual_binding = null;
        $this->refusal_reason = null;
        $this->retrySafely();
    }

    /**
     * The request is tried again from accepted, as a new attempt with no outcome yet.
     */
    public function retry(): void
    {
        $this->attempt_version++;
        $this->outcome = null;
        $this->moveTo(RequestProgress::Accepted);
        $this->saveAndAssert();
        $this->raise(new DriverRequestRetried($this->id));
    }

    /**
     * Marks this new request as a possible duplicate of an uncertain one the user chose to send again.
     */
    public function markPossibleDuplicateOf(self $original): void
    {
        $this->possible_duplicate_of_id = $original->id;
        $this->saveAndAssert();
        $this->raise(new DriverRequestSuspectedDuplicate($this->id, $original->id));
    }

    /**
     * The request waits for the reason given.
     */
    public function hold(PauseReason $reason): void
    {
        $this->pause_reason = $reason;
        $this->row_version++;
        $this->saveAndAssert();
        $this->raise(new DriverRequestHeld($this->id, $reason));
    }

    /**
     * Claims the turn request up to the requested watermark, so a later turn request request raises it instead of adding a row.
     */
    public function claimTurnRequest(int $requested): void
    {
        $this->turn_requested = max($requested, $this->turn_requested);
        $this->row_version++;
        $this->saveAndAssert();
        $this->raise(new DriverRequestTurnClaimed($this->id, $requested));
    }

    /**
     * The driver saw the request's turn requests up to the number given; a lower number changes nothing.
     */
    public function acknowledgeTurnRequest(int $acknowledged): void
    {
        $this->turn_acknowledged = max($acknowledged, $this->turn_acknowledged);
        $this->row_version++;
        $this->saveAndAssert();
        $this->raise(new DriverRequestTurnAcknowledged($this->id, $acknowledged));
    }

    /**
     * Keeps why the host refused the request and whether it proved no process of the driver was made; settling a
     * start on it is the start's own decision.
     */
    public function recordRefusal(HostTurnRefusal $reason, bool $hasCreatedNoProcess): void
    {
        $this->refusal_reason = $reason;
        $this->no_process_created = $hasCreatedNoProcess;
        $this->save();
        $this->raise(new DriverRequestRefusalRecorded($this->id));
    }

    /**
     * Drops the request's payload once its host reported how it ended, as a browser writer's typed text is never kept.
     */
    public function forgetPayload(): void
    {
        $this->message = null;
        $this->parts = null;
        $this->save();
        $this->raise(new DriverRequestPayloadForgotten($this->id));
    }

    /**
     * Its runtime's process ended for good: a stop has been done, anything else can no longer be.
     */
    public function settleAfterExit(): void
    {
        if ($this->operation === DriverOperation::Stop) {
            $this->markApplied('process_exited');

            return;
        }

        $this->finish(RequestProgress::Unavailable, null);
    }

    /**
     * A user found evidence that the uncertain delivery arrived.
     */
    public function resolveAsApplied(): void
    {
        $this->markApplied('resolved_by_user');
    }

    /**
     * A user found evidence that the uncertain delivery never arrived, so it may be retried.
     */
    public function resolveAsNotApplied(): void
    {
        $this->finish(RequestProgress::Unavailable, null);
        $this->raise(new DriverRequestResolvedAsNotApplied($this->id));
    }

    /**
     * Gives the failed setting change a new value in its own place in the queue, as a new attempt; the host then
     * waits for the driver's evidence of it before any content behind it runs.
     */
    public function repairWith(DriverRequestPayload $envelope): void
    {
        $this->carry($envelope);
        $this->payload_digest = $envelope->digestFor($this->operation->value);
        $this->retry();
        $this->raise(new DriverRequestRepaired($this->id, (string) ($this->model ?? $this->effort)));
    }

    /**
     * A newer request took this one's place, so it ends unapplied.
     */
    public function supersede(): void
    {
        $this->finish(RequestProgress::Superseded, null);
        $this->raise(new DriverRequestSuperseded($this->id));
    }

    /**
     * The request is cancelled before it was applied.
     */
    public function cancel(): void
    {
        $attempt = RetryAttempt::findForVersion($this);

        if ($attempt !== null) {
            $attempt->settle(RetryOutcome::Cancelled, self::CANCELLED);
        }

        $this->finish(RequestProgress::Cancelled, null);
        $this->raise(new DriverRequestCancelled($this->id));
    }

    /**
     * The request failed with the outcome given.
     */
    public function fail(RequestOutcome $outcome): void
    {
        $this->finish(RequestProgress::Failed, $outcome);
        $this->raise(new DriverRequestFailed($this->id));
    }

    /**
     * The host could not carry the request out at all, such as when its runtime could not be opened; a user may
     * send it again.
     */
    public function markUnavailable(RequestOutcome $outcome): void
    {
        $this->finish(RequestProgress::Unavailable, $outcome);
        $this->raise(new DriverRequestMarkedUnavailable($this->id));
    }

    /**
     * The request ends without knowing whether the driver received it.
     */
    public function markUncertain(): void
    {
        $this->finish(RequestProgress::DeliveryUncertain, null);
        $this->raise(new DriverRequestMarkedUncertain($this->id));
    }

    /**
     * Takes the payload's typed columns: its message, model, effort or key script.
     */
    public function carry(DriverRequestPayload $envelope): void
    {
        $this->message = $envelope->message;

        $this->parts = MessagePartData::collect($envelope->parts, DataCollection::class);

        $this->model = $envelope->model;
        $this->effort = $envelope->effort;
        $this->script_id = $envelope->scriptId;
        $this->script_version = $envelope->scriptVersion;
        $this->script_parameters = $envelope->scriptParameters;
        $this->navigation_request_id = $envelope->navigationRound?->navigationRequestId;
        $this->navigation_round = $envelope->navigationRound;
    }

    /**
     * Activity of the asked for a turn session after the host took the turn request acknowledges what the host claimed: a turn request promises
     * attention, not reading. A turn request raised since goes back to pending for the next claim.
     */
    public function acknowledgeActivityAt(CarbonImmutable $activityAt): void
    {
        if ($this->turn_claimed === null || $this->staged_at === null || $activityAt->lessThan($this->staged_at)) {
            return;
        }

        $this->acknowledgeTurnRequest($this->turn_claimed);

        if ($this->turn_requested > $this->turn_claimed) {
            $this->accept();

            return;
        }

        $this->markApplied('session_activity');
    }

    /**
     * Settles a turn request of an idle session with nothing pending: no turn starts.
     */
    public function settleWithoutWork(): void
    {
        // The turns asked for so far are claimed and acknowledged together, so the claim of an earlier turn cannot
        // put the request back as pending, which would open a turn and settle it again without end.
        $this->turn_claimed = $this->turn_requested;
        $this->turn_acknowledged = $this->turn_requested;
        $this->markApplied('no_pending_work', RequestOutcome::NoWork);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the request was asked before the process opened, so it was meant for an earlier one.
     */
    public function wasAskedBefore(HostProcess $process): bool
    {
        return $this->created_at < $process->created_at;
    }

    /**
     * Whether the last turn the runtime ran before the given request was stopped by the user.
     */
    public static function isTurnBeforeStopped(AgentRuntime $runtime, int $sequence): bool
    {
        $previous = self::query()->ofRuntime($runtime)
            ->withOperation(DriverOperation::RequestTurn)
            ->withProgress(RequestProgress::Applied)
            ->before($sequence)
            ->highestSequenceFirst()
            ->first();

        return $previous !== null && $previous->outcome === RequestOutcome::Stopped;
    }

    /**
     * Whether the request is still at the row version the caller read.
     */
    public function isAtRowVersion(int $version): bool
    {
        return $this->row_version === $version;
    }

    /**
     * Whether a user may send the request again: it failed or was unavailable, so nothing of it was written.
     */
    public function canRetry(): bool
    {
        return in_array($this->progress, [RequestProgress::Failed, RequestProgress::Unavailable], true);
    }

    /**
     * Whether a new attempt is safe: the request failed and the host proved no process of it ran. Failed or
     * unavailable alone is no proof.
     */
    public function canRetrySafely(): bool
    {
        return $this->canRetry() && $this->no_process_created;
    }

    /**
     * Whether a retry from this row version already made the current attempt, so a second tab gets that attempt.
     */
    public function wasRetriedFrom(int $rowVersion): bool
    {
        return $this->retried_from_version === $rowVersion;
    }

    /**
     * Whether the request may be sent again as a new request: only a delivery whose outcome is unknown.
     */
    public function canSendAgain(): bool
    {
        return $this->operation === DriverOperation::Deliver && $this->progress === RequestProgress::DeliveryUncertain;
    }

    /**
     * Whether the request has not started on its runtime, so cancelling it leaves nothing half done.
     */
    public function canCancel(): bool
    {
        return in_array($this->progress, [RequestProgress::Accepted, RequestProgress::Staged], true);
    }

    /**
     * Whether a user may say how an uncertain delivery ended; a turn request has no delivery to resolve.
     */
    public function canResolve(): bool
    {
        return $this->progress === RequestProgress::DeliveryUncertain && $this->operation !== DriverOperation::RequestTurn;
    }

    /**
     * Whether the request changes a setting of the runtime: its model or its effort.
     */
    public function changesASetting(): bool
    {
        return $this->operation->changesASetting();
    }

    /**
     * Whether a user may repair the request in place: a setting change that failed or could not be made.
     */
    public function canRepair(): bool
    {
        return $this->changesASetting() && $this->canRetry();
    }

    /**
     * Whether the request runs a key script.
     */
    public function isKeyScript(): bool
    {
        return $this->operation === DriverOperation::KeyScript;
    }

    /**
     * Whether the request is a key script stopped part way, which a user may resume or cancel.
     */
    public function isStoppedKeyScript(): bool
    {
        return $this->isKeyScript() && ! $this->progress->isFinal();
    }

    /**
     * Whether the stopped key script reached a step it can go on from.
     */
    public function canResumeScript(): bool
    {
        return $this->isStoppedKeyScript() && $this->script_step !== null;
    }

    /**
     * Whether this request starts the session's process: its initial turn request, or the first message it was opened with.
     */
    public function isStartingRequestOf(string $sessionId): bool
    {
        return $this->isInitialTurnRequestOf($sessionId)
            || ($this->operation === DriverOperation::Deliver && $this->sequence === 1);
    }

    /**
     * Whether this is the turn request a start gives its new session, which bootstraps its driver.
     */
    public function isInitialTurnRequestOf(string $sessionId): bool
    {
        return $this->operation === DriverOperation::RequestTurn
            && $this->idempotency_key === InitialTurnRequestSettlement::keyOf($sessionId);
    }

    // ----------[ Transformers ]----------

    /**
     * The request as its host receives it to carry out, bound to the runtime's session and process generation and the
     * session's supervised start, if it has one; a bootstrap is the initial turn request of a start still proving its
     * conversation.
     */
    public function claimed(AgentRuntime $runtime, string|null $sessionProcessId, bool $isBootstrap): ClaimedRequest
    {
        return new ClaimedRequest(
            $this->agent_runtime_id,
            $this->id,
            $this->sequence,
            $this->attempt_version,
            $this->operation->value,
            $this->message,
            $this->partList(),
            $this->model,
            $this->effort,
            $this->script_id,
            $this->script_version,
            ScriptParameter::listOf($this->script_parameters),
            $this->script_step,
            $this->navigation_request_id,
            $this->navigation_round,
            $runtime->agent_session_id,
            $sessionProcessId,
            $runtime->process_generation,
            $isBootstrap,
        );
    }

    /**
     * The key script this request runs, with its version and parameters, as a navigation request's goal.
     *
     * @throws NavigationRaiseRefused
     */
    public function scriptGoal(): ScriptGoal
    {
        $this->assertKeyScript();

        return new ScriptGoal($this->script_id, $this->script_version, $this->script_parameters);
    }

    /**
     * The delivery's parts in their order; none for any other request.
     *
     * @return list<MessagePartData>
     */
    public function partList(): array
    {
        if ($this->parts === null) {
            return [];
        }

        return array_values($this->parts->all());
    }

    // ----------[ Accessors ]----------

    /**
     * What the caller who asked for this request is told: where it stands and the timing to expect.
     *
     * @return Attribute<DriverReceipt, never>
     */
    protected function receipt(): Attribute
    {
        return Accessor::get(fn () => new DriverReceipt(
            $this->id,
            $this->sequence,
            $this->operation,
            $this->progress,
            $this->expected_timing,
            $this->expected_observed_at?->toIso8601String(),
        ));
    }

    /**
     * The request as stored, for readers.
     *
     * @return Attribute<DriverRequestStatus, never>
     */
    protected function status(): Attribute
    {
        return Accessor::get(fn () => RuntimeStates::ofRequest($this));
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentRuntime, $this>
     */
    public function runtime(): BelongsTo
    {
        return $this->belongsTo(AgentRuntime::class, 'agent_runtime_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a request that runs no key script.
     *
     * @phpstan-assert !null $this->script_id
     * @phpstan-assert !null $this->script_version
     *
     * @throws NavigationRaiseRefused
     */
    private function assertKeyScript(): void
    {
        if ($this->script_id === null || $this->script_version === null) {
            throw NavigationRaiseRefused::notAKeyScript($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function finish(RequestProgress $progress, RequestOutcome|null $outcome): void
    {
        $this->moveTo($progress);
        $this->outcome = $outcome;
        $this->save();
    }

    private function moveTo(RequestProgress $progress): void
    {
        $this->progress = $progress;
        $this->row_version++;
    }

    // ----------[ Queries ]----------

    /**
     * When a request of the session's runtime last moved on, none before its first.
     */
    public static function resolveLastMovedAtOf(string $sessionId): CarbonImmutable|null
    {
        $runtime = AgentRuntime::findForSession($sessionId);

        if ($runtime === null) {
            return null;
        }

        $moved = self::query()->ofRuntime($runtime)->max('updated_at');

        if ($moved === null) {
            return null;
        }

        return CarbonImmutable::parse((string) $moved);
    }

    /**
     * The newest request of the session's runtime; none before its runtime opened.
     */
    public static function findNewestOf(string $sessionId): self|null
    {
        $runtime = AgentRuntime::findForSession($sessionId);

        if ($runtime === null) {
            return null;
        }

        return self::query()->ofRuntime($runtime)->highestSequenceFirst()->first();
    }

    /**
     * How many turns of the session's runtime ended: each turn request and message whose turn the driver reported done.
     */
    public static function countTurnsEndedOf(string $sessionId): int
    {
        $runtime = AgentRuntime::findForSession($sessionId);

        if ($runtime === null) {
            return 0;
        }

        return self::query()
            ->ofRuntime($runtime)
            ->withAnyOperation([DriverOperation::RequestTurn, DriverOperation::Deliver])
            ->withProgress(RequestProgress::Applied)
            ->count();
    }

    /**
     * Whether a request of the operation was carried out on the session's runtime.
     */
    public static function hasAppliedOf(string $sessionId, DriverOperation $operation): bool
    {
        $runtime = AgentRuntime::findForSession($sessionId);

        return $runtime !== null && self::query()
            ->ofRuntime($runtime)
            ->withOperation($operation)
            ->withProgress(RequestProgress::Applied)
            ->exists();
    }

    /**
     * The sequence the runtime's next request takes: one past its newest.
     */
    public static function resolveNextSequence(AgentRuntime $runtime): int
    {
        return (int) self::query()->ofRuntime($runtime)->max('sequence') + 1;
    }

    // ----------[ Scopes ]----------

    /**
     * The requests by created at descending, the newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestCreatedFirst(Builder $query): void
    {
        $query->orderByDesc('created_at');
    }

    /**
     * The requests no older request of their runtime waits in front of: while an accepted request of the runtime is
     * given back to wait past the time given, by a retry or the staged give-back, nothing sent after it overtakes it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function behindNoWaitingRequest(Builder $query, CarbonImmutable $at): void
    {
        $query->whereNotExists(self::query()->from('driver_requests', 'waiting')
            ->withProgress(RequestProgress::Accepted)
            ->excludingControl()
            ->where('waiting.offer_after', '>', $at)
            ->whereColumn('waiting.agent_runtime_id', 'driver_requests.agent_runtime_id')
            ->whereColumn('waiting.sequence', '<', 'driver_requests.sequence'));
    }

    /**
     * The requests that may be offered to their host at the time given: none given back to wait past it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function offerable(Builder $query, CarbonImmutable $at): void
    {
        $query->where(
            fn (Builder $offerable) => $offerable->whereNull('offer_after')->orWhere('offer_after', '<=', $at),
        );
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function offeredAgainBy(Builder $query, CarbonImmutable $at): void
    {
        $query->withProgress(RequestProgress::Accepted)->where('offer_after', '<=', $at)->orderBy('offer_after');
    }

    /**
     * The runtimes' requests a driver started and did not finish, staged or applying, which a new worker takes up
     * first.
     *
     * @param  Builder<self>  $query
     * @param  Collection<int, AgentRuntime>  $runtimes
     */
    #[Scope]
    protected function inFlightForAny(Builder $query, Collection $runtimes): void
    {
        $query->whereIn('agent_runtime_id', $runtimes->modelKeys())
            ->whereIn('progress', [RequestProgress::Staged, RequestProgress::Applying]);
    }

    /**
     * The requests a runtime is still carrying out.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function applyingOn(Builder $query, AgentRuntime $runtime): void
    {
        $query->where('agent_runtime_id', $runtime->id)->where('progress', RequestProgress::Applying);
    }

    /**
     * The deliveries and turn requests still applying since before this moment: turns that have run that long.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function turnsApplyingSince(Builder $query, CarbonImmutable $before): void
    {
        $query->whereIn('operation', [DriverOperation::Deliver, DriverOperation::RequestTurn])
            ->where('progress', RequestProgress::Applying)
            ->where('updated_at', '<', $before);
    }

    /**
     * The Check status requests no host has answered since before this moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unansweredReadinessChecksSince(Builder $query, CarbonImmutable $before): void
    {
        $query->where('operation', DriverOperation::ResendReadiness)
            ->whereIn('progress', RequestProgress::open())
            ->where('created_at', '<', $before);
    }

    /**
     * The runtime's requests.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofRuntime(Builder $query, AgentRuntime $runtime): void
    {
        $query->where('agent_runtime_id', $runtime->id);
    }

    /**
     * The requests still open.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereIn('progress', RequestProgress::open());
    }

    /**
     * The rows of any of the given agent runtimes.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, string>|Builder<covariant Model>|Closure  $ids
     */
    #[Scope]
    protected function ofAgentRuntimes(Builder $query, array|Builder|Closure $ids): void
    {
        $query->whereIn('agent_runtime_id', $ids);
    }

    /**
     * The rows of the given agent runtime.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofAgentRuntime(Builder $query, string $runtimeId): void
    {
        $query->where('agent_runtime_id', $runtimeId);
    }

    /**
     * The rows of the given idempotency key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withIdempotencyKey(Builder $query, string $idempotencyKey): void
    {
        $query->where('idempotency_key', $idempotencyKey);
    }

    /**
     * The rows of any of the given progresses.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, RequestProgress>|Builder<covariant Model>|Closure  $progresses
     */
    #[Scope]
    protected function withAnyProgress(Builder $query, array|Builder|Closure $progresses): void
    {
        $query->whereIn('progress', $progresses);
    }

    /**
     * The rows of the given operation.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withOperation(Builder $query, DriverOperation $operation): void
    {
        $query->where('operation', $operation);
    }

    /**
     * The rows of the given navigation request.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofNavigationRequest(Builder $query, string $requestId): void
    {
        $query->where('navigation_request_id', $requestId);
    }

    /**
     * The rows of any of the given operations.
     *
     * @param  Builder<self>  $query
     * @param  array<array-key, DriverOperation>|Builder<covariant Model>|Closure  $operations
     */
    #[Scope]
    protected function withAnyOperation(Builder $query, array|Builder|Closure $operations): void
    {
        $query->whereIn('operation', $operations);
    }

    /**
     * The rows of the given progress.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withProgress(Builder $query, RequestProgress $progress): void
    {
        $query->where('progress', $progress);
    }

    /**
     * The rows by sequence descending.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bySequenceDescending(Builder $query): void
    {
        $query->orderByDesc('sequence');
    }

    /**
     * The rows by sequence.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function bySequence(Builder $query): void
    {
        $query->orderBy('sequence');
    }

    /**
     * The rows by updated at.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byUpdatedAt(Builder $query): void
    {
        $query->orderBy('updated_at');
    }

    /**
     * The rows with their runtime loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRuntime(Builder $query): void
    {
        $query->with('runtime');
    }

    /**
     * The rows with their runtime's session loaded.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withRuntimeSession(Builder $query): void
    {
        $query->with('runtime.session');
    }

    /**
     * The requests of any operation but a control one.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function excludingControl(Builder $query): void
    {
        $query->whereNotIn('operation', DriverOperation::control());
    }

    /**
     * The requests placed before the given sequence number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function before(Builder $query, int $sequence): void
    {
        $query->where('sequence', '<', $sequence);
    }

    /** @param  Builder<self>  $query */
    #[Scope]
    protected function highestSequenceFirst(Builder $query): void
    {
        $query->orderByDesc('sequence');
    }
}
