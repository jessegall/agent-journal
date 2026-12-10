<?php

declare(strict_types=1);

namespace App\Deprecated\Processes\Models;

use App\Deprecated\Access\Models\User;
use App\Deprecated\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Accessor;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Models\Support\Project\ProjectMembership;
use App\Deprecated\Processes\Data\ExecutionPlan;
use App\Deprecated\Processes\Data\RunOutcomeSummaryData;
use App\Deprecated\Processes\Dtos\PublishedResult;
use App\Deprecated\Processes\Dtos\RunAdmission;
use App\Deprecated\Processes\Dtos\RunStatus;
use App\Deprecated\Processes\Dtos\SegmentKey;
use App\Deprecated\Processes\Enums\CaptureStatus;
use App\Deprecated\Processes\Enums\LifecycleStatus;
use App\Deprecated\Processes\Enums\RunLogicalResult;
use App\Deprecated\Processes\Enums\RunMode;
use App\Deprecated\Processes\Enums\RunOrigin;
use App\Deprecated\Processes\Enums\RunRequestIntent;
use App\Deprecated\Processes\Enums\ShellDialect;
use App\Deprecated\Processes\Events\OutputReadAcknowledged;
use App\Deprecated\Processes\Events\ProcessRunAdmitted;
use App\Deprecated\Processes\Events\ProcessRunConsumed;
use App\Deprecated\Processes\Events\ProcessRunEnded;
use App\Deprecated\Processes\Events\ProcessRunExecRecorded;
use App\Deprecated\Processes\Events\ProcessRunGroupRecorded;
use App\Deprecated\Processes\Events\ProcessRunHeartbeatRecorded;
use App\Deprecated\Processes\Events\ProcessRunLost;
use App\Deprecated\Processes\Events\ProcessRunMarkedStale;
use App\Deprecated\Processes\Events\ProcessRunOutcomeUserRevoked;
use App\Deprecated\Processes\Events\ProcessRunSpawned;
use App\Deprecated\Processes\Events\ProcessRunStopped;
use App\Deprecated\Processes\Events\ProcessRunUpdateCounted;
use App\Deprecated\Processes\Events\ProcessRunWatched;
use App\Deprecated\Processes\Events\UnknownShellCommandAdmitted;
use App\Deprecated\Processes\Exceptions\RetryRefused;
use App\Deprecated\Processes\Exceptions\RunNotWatched;
use App\Deprecated\Processes\Models\Concerns\Api\ProcessRunRelationApi;
use App\Deprecated\Processes\Resources\ProcessRunResource;
use App\Deprecated\Projects\Contracts\ProjectOwned;
use App\Deprecated\Projects\Models\Project;
use App\Deprecated\Records\Contracts\AuthoredModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Shell\Enums\WaitPolicy;
use App\Deprecated\Shell\Models\EvidencePermit;
use App\Deprecated\Shell\Models\EvidenceRead;
use App\Deprecated\Support\IdList;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use PhpOption\Option;
use App\Deprecated\Processes\Models\RunOutcome;
use App\Deprecated\Processes\Models\SegmentRun;
use App\Deprecated\Processes\Models\ResultReceipt;
use App\Deprecated\Processes\Models\ProcessEvent;
use App\Deprecated\Processes\Models\ProcessOutput;
use App\Deprecated\Processes\Models\RunResultConflict;

/**
 * @property string $id
 * @property string $admission_id
 * @property RunMode $mode
 * @property string|null $project_id
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property string $source_digest
 * @property ShellDialect $dialect
 * @property string $plan_digest
 * @property string $registry_revision
 * @property string $policy_revision
 * @property LifecycleStatus $lifecycle
 * @property CaptureStatus $capture_state
 * @property string|null $stop_reason
 * @property CarbonImmutable|null $stop_requested_at
 * @property string $stale_reason
 * @property int $update_sequence
 * @property string $event_key_hash
 * @property string $consuming_key_hash
 * @property string $working_folder
 * @property ExecutionPlan $plan
 * @property WaitPolicy $wait_policy
 * @property int|null $wait_veto_node
 * @property string $wait_veto_reason
 * @property int $foreground_seconds
 * @property CarbonImmutable|null $consumed_at
 * @property CarbonImmutable|null $heartbeat_at
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $ended_at
 * @property RunRequestIntent $request_intent
 * @property string|null $responsible_type
 * @property string|null $responsible_id
 * @property string|null $outcome_user_id
 * @property string $attempt_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $reader_deadline_at
 * @property RunOrigin $origin
 * @property string|null $initiating_session_id
 * @property string|null $container_id
 * @property string|null $exec_id
 * @property int|null $process_group_id
 * @property CarbonImmutable|null $watched_accepted_at
 * @property string|null $name
 * @property-read RunOutcome|null $attemptOutcome
 * @property-read string $command_line
 * @property-read Collection<int, ProcessEvent> $events
 * @property-read int|null $events_count
 * @property-read Collection<int, EvidencePermit> $evidencePermits
 * @property-read int|null $evidence_permits_count
 * @property-read Collection<int, EvidenceRead> $evidenceReads
 * @property-read int|null $evidence_reads_count
 * @property-read int $foreground_seconds_left
 * @property-read SegmentRun|null $newestSegment
 * @property-read int $next_event_sequence
 * @property-read Option<RunOutcome> $outcome
 * @property-read int $outcome_version
 * @property-read Collection<int, RunOutcome> $outcomes
 * @property-read int|null $outcomes_count
 * @property-read Collection<int, ProcessOutput> $processOutputs
 * @property-read int|null $process_outputs_count
 * @property-read Project|null $project
 * @property-read int<0, max> $reader_seconds_left
 * @property-read Collection<int, SegmentRun> $recentlyWrittenSegments
 * @property-read int|null $recently_written_segments_count
 * @property-read RecordMetadata $record_metadata
 * @property-read Collection<int, ResultReceipt> $resultReceipts
 * @property-read int|null $result_receipts_count
 * @property-read Collection<int, RunResultConflict> $runResultConflicts
 * @property-read int|null $run_result_conflicts_count
 * @property-read RunStatus $run_status
 * @property-read Collection<int, SegmentRun> $segment_batch
 * @property-read Collection<int, SegmentRun> $segments
 * @property-read int|null $segments_count
 * @property-read Collection<int, SegmentRun> $segments_in_order
 * @property-read Collection<int, SegmentRun> $segments_awaiting_assessment
 * @property-read Collection<int, SegmentRun> $segments_in_order
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class ProcessRun extends JournalModel implements AuthoredModel, ProjectOwned, RootModel
{
    use BelongsToOneActor;
    use Linkable;
    use ProcessRunRelationApi;
    use ProjectMembership;

    /**
     * The most segments, attempts included, a run reads with itself.
     */
    public const int SEGMENT_LIMIT = 500;

    /**
     * How long a running run's supervisor may stay silent before the run counts as lost.
     */
    public const int REPLAY_WINDOW_SECONDS = 60;

    /**
     * The seconds a run's readers may still take after it ended before the waiting agent is answered without them.
     */
    public const int READER_GRACE_SECONDS = 5;

    /**
     * The most unfinished runs of a project one change marks stale at once.
     */
    public const int STALE_BATCH = 1_000;

    /**
     * The most runs one cleaning of process output takes.
     */
    public const int CLEANING_BATCH = 100;

    /**
     * The most commands an agent's terminal lists.
     */
    public const int TERMINAL_LIMIT = 50;

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'lifecycle' => 'queued',
        'capture_state' => 'recording',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mode' => RunMode::class,
            'origin' => RunOrigin::class,
            'process_group_id' => 'integer',
            'watched_accepted_at' => 'immutable_datetime',
            'dialect' => ShellDialect::class,
            'lifecycle' => LifecycleStatus::class,
            'capture_state' => CaptureStatus::class,
            'started_at' => 'immutable_datetime',
            'stop_requested_at' => 'immutable_datetime',
            'ended_at' => 'immutable_datetime',
            'reader_deadline_at' => 'immutable_datetime',
            'plan' => ExecutionPlan::class,
            'wait_policy' => WaitPolicy::class,
            'wait_veto_node' => 'integer',
            'foreground_seconds' => 'integer',
            'consumed_at' => 'immutable_datetime',
            'heartbeat_at' => 'immutable_datetime',
            'request_intent' => RunRequestIntent::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A run admitted for the actor, queued with its plan and nothing started yet.
     */
    public static function create(ActorReference $actor, RunAdmission $admission): self
    {
        $run = new self();
        $run->setAdmission($admission, $actor);
        $run->saveAndAssert();

        if ($admission->inboxAddress !== null) {
            $run->raise(new ProcessRunAdmitted($run->id, $admission->inboxAddress));
        }

        if (self::hasUnclassifiedPrograms($admission)) {
            $run->raise(new UnknownShellCommandAdmitted($run->id, $actor, $admission->unclassifiedPrograms));
        }

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * A rule, binding or policy the run was admitted under changed: an admission not yet started is refused, and a
     * running run starts no further segment; segments already started keep their records.
     */
    public function markStale(string $reason): void
    {
        $this->stale_reason = $reason;
        $this->save();
        $this->raise(new ProcessRunMarkedStale($this->id, $reason));
    }

    /**
     * Takes the number of the next live update of this run, one higher than the last, for one of its segments; the
     * page is notified of the segment's change once it is saved.
     */
    public function countUpdateOf(string $segmentRunId): void
    {
        $this->update_sequence++;
        $this->save();
        $this->raise(new ProcessRunUpdateCounted($this->id, $this->update_sequence, $segmentRunId));
    }

    /**
     * Consumes the run for the request key and answers its event key, the same again for the same key; another key,
     * or a run its host already reported on, answers null.
     */
    public function consumeFor(string $requestKey, string $appKey): string|null
    {
        $keyDigest = hash('sha256', $requestKey);
        $eventKey = hash_hmac('sha256', $this->id.$requestKey, $appKey);

        if ($this->consumed_at !== null) {
            return $this->reusedEventKey($keyDigest, $eventKey);
        }

        $this->beginConsumption($keyDigest, $eventKey);
        $this->save();
        $this->raise(new ProcessRunConsumed($this->id));

        return $eventKey;
    }

    /**
     * Notes the moment the run's first segment spawned, its real start, which comes after its admission was consumed.
     */
    public function recordSpawn(): void
    {
        if ($this->started_at !== null) {
            return;
        }

        $this->started_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ProcessRunSpawned($this->id));
    }

    /** Records when the supervisor last reported the run alive. */
    public function recordHeartbeat(): void
    {
        $this->heartbeat_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ProcessRunHeartbeatRecorded($this->id));
    }

    /**
     * Records that the run's supervisor reported its end, so it is no longer running.
     */
    public function markEnded(): void
    {
        $this->lifecycle = LifecycleStatus::Ended;
        $this->reader_deadline_at = CarbonImmutable::now()->addSeconds(self::READER_GRACE_SECONDS);
        $this->save();
        $this->raise(new ProcessRunEnded($this->id));
    }

    /**
     * The agent's session started the run with start_process: it runs as one docker exec in that session's work
     * container.
     */
    public function watchIn(string $sessionId, CarbonImmutable $at, string $name): void
    {
        $this->origin = RunOrigin::Watched;
        $this->name = $name;
        $this->initiating_session_id = $sessionId;
        $this->watched_accepted_at = $at;
        $this->saveAndAssert();
        $this->raise(new ProcessRunWatched($this->id));
    }

    /**
     * The session that started the watched run with start_process.
     *
     * @throws RunNotWatched
     */
    public function watchingSessionId(): string
    {
        $this->assertWatched();

        return (string) $this->initiating_session_id;
    }

    /**
     * The watched run's supervisor made the exec its command runs in, in its session's work container, before it
     * starts it.
     */
    public function recordExec(string $containerId, string $execId): void
    {
        $this->container_id = $containerId;
        $this->exec_id = $execId;
        $this->saveAndAssert();
        $this->raise(new ProcessRunExecRecorded($this->id));
    }

    /**
     * The watched run's command started and named the process group it leads.
     */
    public function recordProcessGroup(int $groupId): void
    {
        $this->process_group_id = $groupId;
        $this->saveAndAssert();
        $this->raise(new ProcessRunGroupRecorded($this->id));
    }

    /**
     * Nothing more will come from the run's supervisor; its unfinished segments were marked lost.
     */
    public function markLost(): void
    {
        $this->lifecycle = LifecycleStatus::Lost;
        $this->save();
        $this->raise(new ProcessRunLost($this->id));
    }

    /**
     * Asks the run to stop, once: it starts no further segment, and it is stopped only when its supervisor reports that
     * its process group ended, so the journal never claims a stop it has no evidence of.
     */
    public function requestStop(string $reason): void
    {
        if ($this->stop_requested_at !== null) {
            return;
        }

        $this->stop_reason = $reason;
        $this->stop_requested_at = CarbonImmutable::now();
        $this->markStale("stopped: {$reason}");
    }

    /**
     * Notes that someone read the run's output as it stood at the shown revision; when it is the actor who runs it,
     * that revision has reached it, and a correction made since stays to be told.
     */
    public function noteReadBy(ActorReference $reader, int $shownRevision): void
    {
        if ($this->isByActor($reader)) {
            $this->raise(new OutputReadAcknowledged($this->id, $shownRevision));
        }
    }

    /**
     * Whether it was admitted to go on past its agent's foreground wait, as a one-shot check or build is.
     */
    public function isTimed(): bool
    {
        return $this->wait_policy === WaitPolicy::Timed;
    }

    /**
     * Whether its admission was never consumed, so nothing of it can have started and a stop needs no evidence.
     */
    public function isUnclaimed(): bool
    {
        return $this->consumed_at === null;
    }

    /**
     * The run was stopped, for the reason given.
     */
    public function markStopped(string $reason): void
    {
        $this->lifecycle = LifecycleStatus::Stopped;
        $this->stop_reason = $reason;
        $this->save();
        $this->raise(new ProcessRunStopped($this->id, $reason));
    }

    /**
     * The user a request on the run's behalf entitled to its outcome no longer is.
     */
    public function revokeOutcomeUser(): void
    {
        $this->outcome_user_id = null;
        $this->save();
        $this->raise(new ProcessRunOutcomeUserRevoked($this->id));
    }

    // ----------[ Predicates ]----------

    /**
     * Whether its result may answer the agent: an evidence run never gets a result receipt.
     *
     * Whether every segment ended on its own and its output was captured complete, as a sample must to be evidence.
     */
    public function hasCompleteEvidence(): bool
    {
        $segments = $this->segments()->limit(self::SEGMENT_LIMIT)->get();

        return $segments->isNotEmpty() && $this->isEverySegmentCaptured($segments);
    }

    /**
     * Whether every segment of the run has reached a final state, so its evidence can be judged.
     */
    public function hasEnded(): bool
    {
        $segments = $this->segments()->limit(self::SEGMENT_LIMIT)->get();

        return self::areAllSegmentsFinal($segments);
    }

    /**
     * Whether every segment it was read with has reached a final state; a run read with no segment has not ended.
     */
    public function areLoadedSegmentsFinal(): bool
    {
        return self::areAllSegmentsFinal($this->segments);
    }

    /**
     * Whether someone asked the run to stop, from its page or as its agent's stop.
     */
    public function isStopRequested(): bool
    {
        return $this->stop_requested_at !== null;
    }

    /**
     * Whether the actor is the run's responsible actor or the user its request entitled to the outcome.
     */
    public function hasOutcomeFor(ActorReference $actor): bool
    {
        foreach ($this->outcomeAudience() as $member) {
            if ($this->isAudienceActor($member, $actor)) {
                return true;
            }
        }

        return false;
    }

    public function isStopped(): bool
    {
        return $this->lifecycle === LifecycleStatus::Stopped;
    }

    public function isStale(): bool
    {
        return $this->stale_reason !== '';
    }

    public function canReply(): bool
    {
        return $this->mode === RunMode::Normal;
    }

    /**
     * Whether the host that took the run has sent anything for it: a heartbeat or a segment.
     */
    public function hasContactFromItsHost(): bool
    {
        return $this->heartbeat_at !== null || $this->segments()->exists();
    }

    /**
     * Whether a host's event carries this run's event key.
     */
    public function acceptsEventKey(string $key): bool
    {
        return $this->event_key_hash !== '' && hash_equals($this->event_key_hash, hash('sha256', $key));
    }

    /**
     * Whether the host has gone quiet: no heartbeat for longer than the suspect limit while the run is running.
     */
    public function hasMissedHeartbeats(int $quietSeconds = 15): bool
    {
        $lastSign = $this->heartbeat_at ?? $this->consumed_at;

        return $this->lifecycle === LifecycleStatus::Running
            && $lastSign?->lessThan(CarbonImmutable::now()->subSeconds($quietSeconds)) === true;
    }

    /**
     * Whether any output of the run went on past its wait.
     */
    public function hasMovedOnOutput(): bool
    {
        return $this->processOutputs()->movedOn()->exists();
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProcessRunResource
    {
        return ProcessRunResource::from($this);
    }

    /**
     * The run's outcome as its safe summary: its label, project, attempt and result; none while it has no outcome.
     *
     * @return Option<RunOutcomeSummaryData>
     */
    public function outcomeSummary(bool $canOpenFullRun): Option
    {
        return $this->outcome->map(fn (RunOutcome $outcome) => $this->summaryOf($outcome, $canOpenFullRun));
    }

    /**
     * Who receives of the attempt's result: the responsible actor and the user a request on its behalf entitled. A
     * success reaches them only for a run someone asked for, a failure or an unknown result always, a stop never.
     *
     * @return list<ActorReference>
     */
    public function outcomeRecipients(RunLogicalResult $result): array
    {
        $isNotified = match ($result) {
            RunLogicalResult::Succeeded => $this->request_intent->isRequested(),
            RunLogicalResult::Failed, RunLogicalResult::Unknown => true,
            RunLogicalResult::Stopped => false,
        };

        if ($isNotified) {
            return $this->outcomeAudience();
        }

        return [];
    }

    /**
     * Every byte each segment of the run printed, one range for each stream it wrote, as a shell that showed it whole.
     *
     * @return list<EvidenceRange>
     */
    public function shownRanges(): array
    {
        $segments = $this->segments()->limit(self::SEGMENT_LIMIT)->get();

        return array_merge([], ...$segments->map(fn (SegmentRun $segment) => $segment->shownRanges())->all());
    }

    /**
     * The run's result receipt of this id, none when the run has no such receipt.
     *
     * @return Option<ResultReceipt>
     */
    public function resultReceiptOf(string $receiptId): Option
    {
        return Option::fromValue($this->resultReceipts()->find($receiptId));
    }

    /**
     * The run's receipt of this id as another domain reads it, none when there is no such receipt or a newer one
     * replaced it.
     *
     * @return Option<PublishedResult>
     */
    public function currentResultOf(string $receiptId): Option
    {
        $receipt = $this->resultReceiptOf($receiptId);
        $current = $receipt->filter(static fn (ResultReceipt $found) => $found->isCurrent());

        return $current->map(static fn (ResultReceipt $receipt) => $receipt->published_result);
    }

    /**
     * The current result receipt of the run's segment, none before one was published.
     *
     * @return Option<ResultReceipt>
     */
    public function currentReceiptOf(string $segmentRunId): Option
    {
        return Option::fromValue($this->resultReceipts()->current()->ofSegmentRun($segmentRunId)->first());
    }

    /**
     * The newest attempt of the run's segment at this syntax node, none when the run has none there.
     *
     * @return Option<SegmentRun>
     */
    public function latestAttemptAt(int $node): Option
    {
        return Option::fromValue($this->segments()->atNode($node)->newestAttemptFirst()->first());
    }

    /**
     * The run's segment of this id, none when the run has no such segment.
     *
     * @return Option<SegmentRun>
     */
    public function segmentOf(string $segmentId): Option
    {
        return Option::fromValue($this->segments()->find($segmentId));
    }

    /**
     * The run's segment at this key, none when the run has none there.
     *
     * @return Option<SegmentRun>
     */
    public function segmentAt(SegmentKey $segment): Option
    {
        return Option::fromValue($this->segments()->atNode($segment->node)->withAttempt($segment->attempt)->first());
    }

    // ----------[ Accessors ]----------

    /**
     * The segments it was read with, in the order they ran: by syntax node, then attempt.
     *
     * @return Attribute<Collection<int, SegmentRun>, never>
     */
    protected function segmentsInOrder(): Attribute
    {
        return Accessor::get(fn () => $this->segments->sortBy(['syntax_node', 'attempt'])->values());
    }

    /**
     * The run's ended segments that are not assessed yet, at most one batch of them.
     *
     * @return Attribute<Collection<int, SegmentRun>, never>
     */
    protected function segmentsAwaitingAssessment(): Attribute
    {
        return Accessor::get(fn () => $this->segments()->awaitingAssessment()->get());
    }

    /**
     * The run's segments, at most as many as a run reads with itself.
     *
     * @return Attribute<Collection<int, SegmentRun>, never>
     */
    protected function segmentBatch(): Attribute
    {
        return Accessor::get(fn () => $this->segments()->limit(self::SEGMENT_LIMIT)->get());
    }

    /**
     * The seconds the run's readers still have to give their results after it ended; none before its end or once the
     * deadline passed.
     *
     * @return Attribute<int<0, max>, never>
     */
    protected function readerSecondsLeft(): Attribute
    {
        return Accessor::get($this->secondsBeforeReaderDeadline(...));
    }

    /**
     * How many seconds of its foreground wait are left, counted from its real start; the whole wait before it starts.
     *
     * @return Attribute<int, never>
     */
    protected function foregroundSecondsLeft(): Attribute
    {
        return Accessor::get($this->foregroundSecondsNotSpent(...));
    }

    /**
     * The line the run runs, as its user wrote it.
     *
     * @return Attribute<string, never>
     */
    protected function commandLine(): Attribute
    {
        return Accessor::get(fn (): string => $this->plan->shownLine());
    }

    /** @return Attribute<RunStatus, never> */
    protected function runStatus(): Attribute
    {
        return Accessor::get(fn () => new RunStatus(
            $this->lifecycle,
            $this->capture_state,
            $this->started_at,
            $this->ended_at,
        ));
    }

    /**
     * The sequence the run's next event takes.
     *
     * @return Attribute<int, never>
     */
    protected function nextEventSequence(): Attribute
    {
        return Accessor::get(fn () => (int) $this->events()->max('sequence') + 1);
    }

    /**
     * The logical result recorded for the run's attempt, none before one is recorded.
     *
     * @return Attribute<Option<RunOutcome>, never>
     */
    protected function outcome(): Attribute
    {
        return Accessor::get(fn () => Option::fromValue($this->attemptOutcome));
    }

    /**
     * The newest outcome version of the run, 0 before any.
     *
     * @return Attribute<int, never>
     */
    protected function outcomeVersion(): Attribute
    {
        return Accessor::get(fn () => (int) $this->outcomes()->max('version'));
    }

    // ----------[ Relations ]----------

    /**
     * The run's event at this sequence, none before it is noted.
     *
     * @return Option<ProcessEvent>
     */
    public function eventAt(int $sequence): Option
    {
        return Option::fromValue($this->events()->atSequence($sequence)->first());
    }

    /**
     * What the reader read of the run's output, at most this many reads.
     *
     * @return Collection<int, EvidenceRead>
     */
    public function readsBy(ActorReference $reader, int $limit): Collection
    {
        return $this->evidenceReads()->ofRunReadBy($this, $reader)->limit($limit)->get();
    }

    /**
     * @return HasOne<RunOutcome, $this>
     */
    public function attemptOutcome(): HasOne
    {
        return $this->hasOne(RunOutcome::class, 'attempt_id', 'attempt_id');
    }

    /**
     * @return HasMany<RunOutcome, $this>
     */
    public function outcomes(): HasMany
    {
        return $this->hasMany(RunOutcome::class, 'run_id');
    }

    /**
     * The segment of the run that started last, the command a reader means when it names none.
     *
     * @return HasOne<SegmentRun, $this>
     */
    public function newestSegment(): HasOne
    {
        return $this->hasOne(SegmentRun::class)->startedLastFirst();
    }

    /**
     * @return HasMany<SegmentRun, $this>
     */
    public function segments(): HasMany
    {
        return $this->hasMany(SegmentRun::class);
    }

    /**
     * The run's segments written within the catch-up lookback, the newest first.
     *
     * @return HasMany<SegmentRun, $this>
     */
    public function recentlyWrittenSegments(): HasMany
    {
        return $this->hasMany(SegmentRun::class)->writtenRecently();
    }

    /** @return Collection<int, SegmentRun> */
    public function segmentsAtMost(int $limit): Collection
    {
        return $this->segments()->limit($limit)->get();
    }

    /**
     * @return HasMany<ProcessEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ProcessEvent::class);
    }

    /**
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class, 'project_id');
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to stop what survived a run that was not lost.
     *
     * @throws RetryRefused
     */
    public function assertLost(): void
    {
        if ($this->lifecycle !== LifecycleStatus::Lost) {
            throw RetryRefused::notLost($this->id);
        }
    }

    /**
     * @throws RunNotWatched when no session started the run with start_process
     */
    private function assertWatched(): void
    {
        if ($this->initiating_session_id === null) {
            throw RunNotWatched::of($this->id);
        }
    }

    // ----------[ Internals ]----------

    private function summaryOf(RunOutcome $outcome, bool $canOpenFullRun): RunOutcomeSummaryData
    {
        $runResource = $this->asResource();
        $outcomeResource = $outcome->asResource();
        $label = $outcomeResource->result->summaryFor($this->plan);
        $attemptReference = substr($outcome->attempt_id, -8);

        return new RunOutcomeSummaryData(
            $runResource->id,
            $label,
            $runResource->projectId,
            $attemptReference,
            $outcomeResource->result->value,
            $outcomeResource->updatedAt,
            $canOpenFullRun,
        );
    }

    private function canReuseEventKey(string $digest): bool
    {
        $sameKey = hash_equals($this->consuming_key_hash, $digest);

        return $sameKey && ! $this->hasContactFromItsHost();
    }

    /**
     * The responsible actor and the entitled user, when the run has them.
     *
     * @return list<ActorReference>
     */
    private function outcomeAudience(): array
    {
        $audience = [];

        if ($this->hasResponsibleActor()) {
            $audience[] = ActorReference::fromStored($this->responsible_type, $this->responsible_id);
        }

        if ($this->hasOutcomeRecipient($audience)) {
            $audience[] = ActorReference::ofClass(User::class, $this->outcome_user_id);
        }

        return $audience;
    }

    /**
     * Whether a run's segments have all reached a final state; a run with no segment yet has not ended.
     *
     * @param  Collection<int, SegmentRun>  $segments
     */
    private static function areAllSegmentsFinal(Collection $segments): bool
    {
        return $segments->isNotEmpty() && self::isEverySegmentFinal($segments);
    }

    private function setAdmission(RunAdmission $admission, ActorReference $actor): void
    {
        $this->admission_id = $admission->admissionId;
        $this->mode = $admission->mode;
        $this->project_id = $admission->projectId;
        $this->source_digest = $admission->sourceDigest;
        $this->dialect = $admission->dialect;
        $this->plan_digest = $admission->plan->canonicalDigest();
        $this->registry_revision = $admission->registryRevision;
        $this->policy_revision = $admission->policyRevision;
        $this->working_folder = $admission->workingFolder;
        $this->plan = $admission->plan;
        $this->wait_policy = $admission->wait->policy;
        $this->wait_veto_node = $admission->wait->vetoNode;
        $this->wait_veto_reason = $admission->wait->vetoReason;
        $this->foreground_seconds = $admission->foregroundSeconds;
        $this->request_intent = $admission->intent;
        $this->responsible_type = $admission->intent->isRequested() ? $actor->type : null;
        $this->responsible_id = $admission->intent->isRequested() ? $actor->id : null;
        $this->outcome_user_id = $admission->outcomeUserId;
        $this->attempt_id = $this->newUniqueId();
        $this->belongTo($actor);
    }

    private function reusedEventKey(string $digest, string $eventKey): string|null
    {
        if ($this->canReuseEventKey($digest)) {
            return $eventKey;
        }

        return null;
    }

    private function beginConsumption(string $keyDigest, string $eventKey): void
    {
        $this->consuming_key_hash = $keyDigest;
        $this->event_key_hash = hash('sha256', $eventKey);
        $this->consumed_at = CarbonImmutable::now();
        $this->lifecycle = LifecycleStatus::Running;
    }

    // ----------[ Queries ]----------

    protected static function showsGlobalRecords(): bool
    {
        return true;
    }

    // ----------[ Scopes ]----------

    /**
     * The runs holding a segment written within the catch-up lookback.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function holdingRecentlyWrittenSegments(Builder $query): void
    {
        $since = CarbonImmutable::now()->subMinutes(SegmentRun::CATCH_UP_LOOKBACK_MINUTES);

        $query->whereHas('segments', static fn (Builder $segments) => $segments->withOutputSince($since));
    }

    /**
     * The run whose output has this number.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function holdingOutputNumbered(Builder $query, int $number): void
    {
        $query->whereHas('processOutputs', static fn (Builder $outputs) => $outputs->numbered($number));
    }

    /**
     * A batch of the runs among these ids, whoever started them.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function cleaningBatch(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->acrossActors()->whereKey($flatIds)->limit(self::CLEANING_BATCH);
    }

    /**
     * The runs among the ids, whichever actor started them.
     *
     * @param  Builder<self>  $query
     * @param  string|list<string>  ...$ids
     */
    #[Scope, ResolverNarrowing]
    protected function anyActorAmong(Builder $query, array|string ...$ids): void
    {
        $flatIds = IdList::flatten($ids);

        $query->acrossActors()->whereKey($flatIds);
    }

    /**
     * Only the id of each run, as a subquery.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ids(Builder $query): void
    {
        $query->select('id');
    }

    /**
     * Runs read with all their segments, at most SEGMENT_LIMIT of them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function withAllSegments(Builder $query): void
    {
        $query->with('segments');
    }

    /**
     * Runs newest first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * A batch of the project's unfinished runs, whoever started them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function unfinishedInProject(Builder $query, string $projectId): void
    {
        $query->acrossActors()->inProject($projectId)->unfinished()->limit(self::STALE_BATCH);
    }

    /**
     * Runs that have not ended: admissions not yet started and runs still going.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function unfinished(Builder $query): void
    {
        $query->whereIn('lifecycle', [
            LifecycleStatus::Queued->value,
            LifecycleStatus::Running->value,
            LifecycleStatus::Draining->value,
        ]);
    }

    /**
     * Running runs of any actor whose supervisor has been silent longer than the replay window, at most this many.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function lostCandidates(Builder $query, int $limit): void
    {
        $moment = CarbonImmutable::now()->subSeconds(self::REPLAY_WINDOW_SECONDS);

        $query->acrossActors()->silentSince($moment)->limit($limit);
    }

    /**
     * The runs still running that sent nothing since the moment.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function silentSince(Builder $query, CarbonImmutable $moment): void
    {
        $query->where('lifecycle', LifecycleStatus::Running->value)
            ->where(fn (Builder $silent) => $silent->silentOrNeverHeartbeatSince($moment));
    }

    /**
     * The runs the actor started.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofActorId(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }

    /**
     * The actor's newest runs with all their segments, as many as its terminal lists.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function terminalOf(Builder $query, string $actorId): void
    {
        $query->acrossActors()->ofActorId($actorId)->newestFirst()->withAllSegments()->limit(self::TERMINAL_LIMIT);
    }

    /**
     * The rows of the given admission.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function ofAdmission(Builder $query, string $admissionId): void
    {
        $query->where('admission_id', $admissionId);
    }

    /**
     * @return int<0, max>
     */
    private function secondsBeforeReaderDeadline(): int
    {
        if ($this->reader_deadline_at === null) {
            return 0;
        }

        $seconds = (int) ceil(CarbonImmutable::now()->diffInSeconds($this->reader_deadline_at, false));

        return max(0, $seconds);
    }

    private function foregroundSecondsNotSpent(): int
    {
        if ($this->started_at === null) {
            return $this->foreground_seconds;
        }

        $spent = (int) $this->started_at->diffInSeconds(CarbonImmutable::now());

        return max(0, $this->foreground_seconds - $spent);
    }

    /**
     * @param  Collection<int, SegmentRun>  $segments
     */
    private function isEverySegmentCaptured(Collection $segments): bool
    {
        return $segments->every(
            fn (SegmentRun $segment) => $segment->lifecycle === LifecycleStatus::Ended
                    && $segment->capture_state === CaptureStatus::Complete,
        );
    }

    /**
     * @param  Collection<int, SegmentRun>  $segments
     */
    private static function isEverySegmentFinal(Collection $segments): bool
    {
        return $segments->every(fn (SegmentRun $segment) => $segment->lifecycle->isFinal());
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function silentOrNeverHeartbeatSince(Builder $query, CarbonImmutable $moment): void
    {
        $query
            ->where('heartbeat_at', '<', $moment)
            ->orWhere(fn (Builder $never) => $never
                ->whereNull('heartbeat_at')
                ->where('consumed_at', '<', $moment));
    }

    /**
     * The evidence permits of the record.
     *
     * @return HasMany<EvidencePermit, $this>
     */
    public function evidencePermits(): HasMany
    {
        return $this->hasMany(EvidencePermit::class, 'process_run_id');
    }

    /**
     * The evidence reads of the record.
     *
     * @return HasMany<EvidenceRead, $this>
     */
    public function evidenceReads(): HasMany
    {
        return $this->hasMany(EvidenceRead::class, 'process_run_id');
    }

    /**
     * The process outputs of the record.
     *
     * @return HasMany<ProcessOutput, $this>
     */
    public function processOutputs(): HasMany
    {
        return $this->hasMany(ProcessOutput::class, 'process_run_id');
    }

    /**
     * The result receipts of the record.
     *
     * @return HasMany<ResultReceipt, $this>
     */
    public function resultReceipts(): HasMany
    {
        return $this->hasMany(ResultReceipt::class, 'process_run_id');
    }

    /**
     * The run result conflicts of the record.
     *
     * @return HasMany<RunResultConflict, $this>
     */
    public function runResultConflicts(): HasMany
    {
        return $this->hasMany(RunResultConflict::class, 'run_id');
    }

    private static function hasUnclassifiedPrograms(RunAdmission $admission): bool
    {
        return $admission->unclassifiedPrograms !== [];
    }

    private function isAudienceActor(ActorReference $member, ActorReference $actor): bool
    {
        return $member->type === $actor->type && $member->id === $actor->id;
    }

    /**
     * @phpstan-assert-if-true !=null $this->responsible_type
     * @phpstan-assert-if-true !=null $this->responsible_id
     */
    private function hasResponsibleActor(): bool
    {
        return $this->responsible_type !== null && $this->responsible_id !== null;
    }

    /**
     * @param  array<array-key, mixed>  $audience
     *
     * @phpstan-assert-if-true !=array{} $audience
     * @phpstan-assert-if-true !=null $this->outcome_user_id
     */
    private function hasOutcomeRecipient(array $audience): bool
    {
        return $audience !== [] && $this->outcome_user_id !== null;
    }
}
