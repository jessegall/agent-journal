<?php

declare(strict_types=1);

namespace App\Processes\Models;

use App\Access\Models\User;
use App\Actors\ActorReference;
use App\Agents\Dtos\EvidenceRange;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Processes\Data\ExecutionPlan;
use App\Processes\Dtos\RunAdmission;
use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\RunLogicalResult;
use App\Processes\Enums\RunMode;
use App\Processes\Enums\RunOrigin;
use App\Processes\Enums\RunPresentation;
use App\Processes\Enums\RunRequestIntent;
use App\Processes\Enums\ShellDialect;
use App\Processes\Events\OutputReadAcknowledged;
use App\Processes\Events\ProcessRunConsumed;
use App\Processes\Events\ProcessRunEnded;
use App\Processes\Events\ProcessRunExecRecorded;
use App\Processes\Events\ProcessRunGroupRecorded;
use App\Processes\Events\ProcessRunLost;
use App\Processes\Events\ProcessRunMarkedStale;
use App\Processes\Events\ProcessRunOutcomeUserRevoked;
use App\Processes\Events\ProcessRunOutlasted;
use App\Processes\Events\ProcessRunSpawned;
use App\Processes\Events\ProcessRunStopped;
use App\Processes\Events\ProcessRunUpdateCounted;
use App\Processes\Events\ProcessRunWatched;
use App\Processes\Events\RunPresentationChanged;
use App\Processes\Events\UnknownShellCommandAdmitted;
use App\Processes\Exceptions\RetryRefused;
use App\Processes\Exceptions\RunNotWatched;
use App\Processes\Resources\ProcessRunResource;
use App\Projects\Contracts\ProjectOwned;
use App\Records\Contracts\AuthoredModel;
use App\Records\Contracts\ReadableModel;
use App\Shell\Enums\WaitPolicy;
use App\States\Data\ChangeOrigin;
use App\States\Data\FactAddress;
use App\Support\Data\RecordIdentity;
use App\Support\Eloquent\Accessor;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\JournalModel;
use App\Support\Eloquent\Project\ProjectMembership;
use App\Support\Reads\Dtos\RelationRead;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * @property string $id
 * @property string $admission_id
 * @property RunMode $mode
 * @property RunOrigin $origin
 * @property string|null $initiating_session_id
 * @property string|null $container_id
 * @property string|null $exec_id
 * @property int|null $process_group_id
 * @property CarbonImmutable|null $watched_accepted_at
 * @property string|null $project_id
 * @property string|null $actor_type
 * @property string|null $actor_id
 * @property string|null $name
 * @property string $source_digest
 * @property ShellDialect $dialect
 * @property string $plan_digest
 * @property string $registry_revision
 * @property string $policy_revision
 * @property LifecycleStatus $lifecycle
 * @property CaptureStatus $capture_state
 * @property string|null $stop_reason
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
 * @property-read string $command_line
 * @property-read int $foreground_seconds_left
 * @property-read int $reader_seconds_left
 * @property CarbonImmutable|null $reader_deadline_at
 * @property CarbonImmutable|null $consumed_at
 * @property CarbonImmutable|null $heartbeat_at
 * @property CarbonImmutable|null $shown_at
 * @property string|null $conversation_inbox_id
 * @property RunPresentation|null $presentation
 * @property int $presentation_revision
 * @property CarbonImmutable|null $started_at
 * @property CarbonImmutable|null $stop_requested_at
 * @property CarbonImmutable|null $ended_at
 * @property RunRequestIntent $request_intent
 * @property string|null $responsible_type
 * @property string|null $responsible_id
 * @property string|null $outcome_user_id
 * @property string $attempt_id
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read Collection<int, ProcessEvent> $events
 * @property-read int|null $events_count
 * @property-read Collection<int, SegmentRun> $segments
 * @property-read int|null $segments_count
 *
 * @mixin \Eloquent
 */
final class ProcessRun extends JournalModel implements AuthoredModel, ProjectOwned, ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use Linkable;
    use ProjectMembership;

    /**
     * How long a quick command runs at most; a run past it shows in its agent's conversation.
     */
    public const int QUICK_COMMAND_SECOND_LIMIT = 10;

    /**
     * The most segments, attempts included, a run reads with itself.
     */
    public const int SEGMENT_LIMIT = 500;

    /**
     * The seconds a run's readers may still take after it ended before the waiting agent is answered without them.
     */
    public const int READER_GRACE_SECONDS = 5;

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
            'shown_at' => 'immutable_datetime',
            'presentation' => RunPresentation::class,
            'presentation_revision' => 'integer',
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
        $run->save();

        if ($admission->unclassifiedPrograms !== []) {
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
     * The number of the next live update of this run, one higher than the last.
     */
    public function nextUpdate(): int
    {
        $this->update_sequence++;
        $this->save();
        $this->raise(new ProcessRunUpdateCounted($this->id, $this->update_sequence));

        return $this->update_sequence;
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
            $sameKey = hash_equals($this->consuming_key_hash, $keyDigest);

            if ($sameKey && ! $this->hasContactFromItsHost()) {
                return $eventKey;
            }

            return null;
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
        $this->present(RunPresentation::Running);
    }

    /**
     * Notes that the run still lives; an agent's run that has gone on past a quick command's wait is shown in its conversation,
     * once.
     */
    public function recordHeartbeat(): void
    {
        $this->heartbeat_at = CarbonImmutable::now();
        $outlasted = $this->outlastsAQuickCommand();

        if ($outlasted) {
            $this->shown_at = $this->heartbeat_at;
        }

        $this->saveAndAssert();

        if ($outlasted) {
            $this->raise(new ProcessRunOutlasted($this->id, $this->owningActor()));
            $this->present(RunPresentation::Running);
        }
    }

    /**
     * Whether an agent's run, not yet shown in its conversation, has run longer than a quick command waits.
     */
    private function outlastsAQuickCommand(): bool
    {
        return $this->shown_at === null
            && ActorReference::fromStored($this->actor_type, $this->actor_id)->isAgent()
            && $this->started_at?->addSeconds(self::QUICK_COMMAND_SECOND_LIMIT)->isPast() === true;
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
     * container, and it is shown in the agent's conversation at once.
     */
    public function watchIn(string $sessionId, CarbonImmutable $at, string $name): void
    {
        $this->origin = RunOrigin::Watched;
        $this->name = $name;
        $this->initiating_session_id = $sessionId;
        $this->watched_accepted_at = $at;
        $this->shown_at = $at;
        $this->saveAndAssert();
        $this->raise(new ProcessRunWatched($this->id));
        $this->present(RunPresentation::Starting);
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
        $this->present(RunPresentation::Lost);
    }

    /**
     * The run's result was recorded or corrected: a shown run shows how it ended.
     */
    public function presentResult(RunLogicalResult $result): void
    {
        $this->present(RunPresentation::ofResult($result));
    }

    /**
     * A shown run that came from a conversation changes how it stands there: the revision counts up and the change is
     * raised. A run that ended never shows as running again, and the same presentation changes nothing.
     */
    private function present(RunPresentation $presentation): void
    {
        if ($this->conversation_inbox_id === null || $this->shown_at === null || ! $this->changesTo($presentation)) {
            return;
        }

        $this->presentation = $presentation;
        $this->presentation_revision++;
        $this->saveAndAssert();
        $origin = $this->presentationOrigin($this->conversation_inbox_id);
        $shownAt = $this->shown_at->toIso8601ZuluString('microsecond');
        $revision = $this->presentation_revision;
        $this->raise(new RunPresentationChanged($this->id, $revision, $presentation, $shownAt, $origin));
    }

    /**
     * Whether the presentation is a change: never the same one again, and never running again once the run ended.
     */
    private function changesTo(RunPresentation $presentation): bool
    {
        $isReopening = $this->presentation?->hasEnded() === true && ! $presentation->hasEnded();

        return $this->presentation !== $presentation && ! $isReopening;
    }

    /**
     * Where a presentation change comes from: this run, its owner, and the conversation it started from, as a new
     * occurrence each time.
     */
    private function presentationOrigin(string $inboxId): ChangeOrigin
    {
        $owner = $this->owningActor();
        $address = FactAddress::agentIn($owner->actorId(), $inboxId);
        $now = CarbonImmutable::now();

        return ChangeOrigin::of((string) Str::ulid(), RecordIdentity::of($this), $now, $owner, $address);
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
     * Whether it went on past its agent's wait under an output number, so its own reply reaches no one.
     */
    public function hasMovedOn(): bool
    {
        return ProcessOutput::hasMovedOnFor($this->id);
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

    /**
     * A user stops the processes a lost run left running; only a lost run has leftover processes to stop.
     */
    public function stopLeftoverProcesses(): void
    {
        $this->assertLost();
        $this->markStale('stopped: the run was lost and a user stopped what survived');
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
            if ($member->type === $actor->type && $member->id === $actor->id) {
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): ProcessRunResource
    {
        return ProcessRunResource::from($this);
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

    // ----------[ Accessors ]----------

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
        return Accessor::get($this->plan->shownLine(...));
    }

    // ----------[ Relations ]----------

    /**
     * @return HasMany<SegmentRun, $this>
     */
    public function segments(): HasMany
    {
        return $this->hasMany(SegmentRun::class);
    }

    /**
     * @return HasMany<ProcessEvent, $this>
     */
    public function events(): HasMany
    {
        return $this->hasMany(ProcessEvent::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses to stop what survived a run that was not lost.
     *
     * @throws RetryRefused
     */
    private function assertLost(): void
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

    /**
     * The responsible actor and the entitled user, when the run has them.
     *
     * @return list<ActorReference>
     */
    private function outcomeAudience(): array
    {
        $audience = [];

        if ($this->responsible_type !== null && $this->responsible_id !== null) {
            $audience[] = ActorReference::fromStored($this->responsible_type, $this->responsible_id);
        }

        if ($audience !== [] && $this->outcome_user_id !== null) {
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
        $this->conversation_inbox_id = $admission->conversation?->inbox->id;
        $this->belongTo($actor);
    }

    private function beginConsumption(string $keyDigest, string $eventKey): void
    {
        $this->consuming_key_hash = $keyDigest;
        $this->event_key_hash = hash('sha256', $eventKey);
        $this->consumed_at = CarbonImmutable::now();
        $this->lifecycle = LifecycleStatus::Running;
    }

    // ----------[ Queries ]----------

    /**
     * The run of this id locked for a change, whoever started it; the system stops and moves any actor's runs.
     */
    public static function findLockedAcrossActors(string $runId): self
    {
        return self::query()->acrossActors()->acrossProjects()->whereKey($runId)->lockForUpdate()->sole();
    }

    protected static function showsGlobalRecords(): bool
    {
        return true;
    }

    /**
     * The ids of every run of the actor, in any project, as a subquery.
     *
     * @return Builder<self>
     */
    public static function findIdsOfActor(string $actorId): Builder
    {
        return self::query()->acrossActors()->ofActorId($actorId)->select('id');
    }

    /**
     * The run with that id whichever actor owns it and in whichever project, for the journal's own work on a run it was
     * handed, such as its supervisor, which runs with no project chosen.
     */
    public static function findForAnyActor(string $id): self
    {
        return self::query()->acrossActors()->acrossProjects()->findOrFail($id);
    }

    /**
     * The run under its row lock, whichever actor owns it, so its result and its output are each recorded once.
     */
    public static function findLockedForAnyActor(string $id): self
    {
        return self::query()->acrossActors()->acrossProjects()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    // ----------[ Scopes ]----------

    /**
     * Runs read with all their segments, at most SEGMENT_LIMIT of them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withAllSegments(Builder $query): void
    {
        $query->with(['segments' => RelationRead::complete(max: self::SEGMENT_LIMIT)->constraint()]);
    }

    /**
     * The actor's newest runs, with their segments, newest first.
     *
     * @return Collection<int, self>
     */
    public static function findNewestOfActor(string $actorId, int $limit): Collection
    {
        return self::query()
            ->acrossActors()
            ->ofActorId($actorId)
            ->newestFirst()
            ->withAllSegments()
            ->limit($limit)
            ->get();
    }

    /**
     * Whether the actor has a run that has not ended yet.
     */
    public static function hasUnfinishedOfActor(string $actorId): bool
    {
        return self::query()->acrossActors()->ofActorId($actorId)->unfinished()->exists();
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
     * Running runs whose supervisor has been silent longer than the replay window.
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
     * The rows of the given admission.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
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
}
