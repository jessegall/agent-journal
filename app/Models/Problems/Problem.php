<?php

declare(strict_types=1);

namespace App\Models\Problems;

use App\Concerns\BoundedReads;
use App\Concerns\Linkable;
use App\Concerns\RaisesEvents;
use App\Contracts\Events\EventSource;
use App\Events\Problems\ProblemChanged;
use App\Hosts\Enums\HostProcessStatus;
use App\Models\Support\JournalModel;
use App\Problems\Enums\ProblemRepairTrigger;
use App\Problems\Enums\ProblemSeverity;
use App\Problems\Enums\ProblemStatus;
use App\Problems\Enums\ProblemTransitionType;
use App\Problems\Enums\ProblemType;
use App\Problems\Exceptions\ProblemRefused;
use App\Problems\Values\ProblemObservation;
use App\Problems\Values\ProblemRepairIntent;
use App\Problems\Values\ProblemSubject;
use App\Records\Contracts\ReadableModel;
use App\Support\ActorReference;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * One occurrence of a problem: open while its subject's active key is set, then fixed by the journal or cleared by
 * itself; every change advances its version, which the owner's actions name.
 *
 * @property string $id
 * @property string|null $active_key
 * @property ProblemObservation $observation
 * @property string $fingerprint
 * @property CarbonImmutable $since
 * @property int $version
 * @property ProblemStatus $status
 * @property CarbonImmutable|null $closed_at
 * @property string|null $closed_reason
 * @property string|null $queued_key
 * @property string|null $queued_fingerprint
 * @property ProblemRepairTrigger|null $queued_trigger
 * @property string|null $attempt_id
 * @property string|null $attempted_fingerprint
 * @property string|null $repair_instruction_id
 * @property string|null $repair_release
 * @property ProblemRepairTrigger|null $repair_trigger
 * @property CarbonImmutable|null $repair_started_at
 * @property string|null $repair_failure
 * @property string|null $recipient_type
 * @property string|null $recipient_id
 * @property string|null $inbox_id
 * @property string|null $message_id
 * @property string|null $handoff_request_id
 * @property int|null $handoff_version
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 *
 * @mixin \Eloquent
 */
final class Problem extends JournalModel implements EventSource, ReadableModel
{
    use BoundedReads;
    use Linkable;
    use RaisesEvents;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'observation' => ProblemObservation::class,
            'status' => ProblemStatus::class,
            'version' => 'integer',
            'handoff_version' => 'integer',
            'queued_trigger' => ProblemRepairTrigger::class,
            'repair_trigger' => ProblemRepairTrigger::class,
            'since' => 'immutable_datetime',
            'repair_started_at' => 'immutable_datetime',
            'closed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Opens the subject's occurrence with one insert that does nothing when the subject already has an active one, so
     * the unique active key decides between two scans; answers the active occurrence, locked.
     */
    public static function create(ProblemObservation $observation): self
    {
        $problem = new self();
        $problem->active_key = $observation->subject->key();
        $problem->record($observation);
        $problem->since = $observation->since;
        $problem->status = ProblemStatus::Open;
        $problem->version = 1;
        $problem->setAttribute($problem->getKeyName(), $problem->newUniqueId());

        if (! $problem->insertIfAbsent()) {
            return self::query()->activeFor($observation->subject)->lockForUpdate()->firstOrFail();
        }

        $problem->raise(new ProblemChanged($problem->id, ProblemTransitionType::New, $observation->title));

        return $problem;
    }

    // ----------[ Mutations ]----------

    /**
     * Records what the source sees now; the same fingerprint seen again changes nothing.
     */
    public function recordObservation(ProblemObservation $observation): void
    {
        if ($this->fingerprint === $observation->fingerprint()) {
            return;
        }

        $this->record($observation);

        // A repair confirmed on the old fingerprint is not this problem's any more.
        if ($this->status === ProblemStatus::Queued) {
            $this->forgetQueue();
            $this->status = ProblemStatus::Open;
        }

        $this->saveChange(ProblemTransitionType::Changed);
    }

    /**
     * Queues the owner's repair of the problem as it is now, under the request's key, for the scan to claim.
     */
    public function queueOwnerRepair(string $key): void
    {
        $this->queueRepair(new ProblemRepairIntent($key, $this->fingerprint, ProblemRepairTrigger::Owner));
    }

    /**
     * Queues the journal's own repair of the problem as it is now, for the scan to claim.
     */
    public function queueAutomaticRepair(string $key): void
    {
        $this->queueRepair(new ProblemRepairIntent($key, $this->fingerprint, ProblemRepairTrigger::Automatic));
    }

    /**
     * The queued repair no longer applies, as its fingerprint changed or the owner's choices refuse it: the problem
     * opens again with its guidance.
     */
    public function releaseQueue(): void
    {
        $this->forgetQueue();
        $this->status = ProblemStatus::Open;
        $this->saveChange(ProblemTransitionType::Changed);
    }

    /**
     * The queued repair could not be placed: the problem opens with the safe reason, and the journal does not try
     * this fingerprint again by itself.
     */
    public function releaseQueueWithReason(string $reason): void
    {
        $this->attempted_fingerprint = $this->queued_fingerprint;
        $this->forgetQueue();
        $this->repair_failure = $reason;
        $this->status = ProblemStatus::Open;
        $this->saveChange(ProblemTransitionType::Failed);
    }

    /**
     * The signed upgrade was accepted for this occurrence: it shows Fixing until the host's inventory settles it.
     */
    public function beginRepair(
        string $attemptId,
        string $instructionId,
        string $release,
        ProblemRepairTrigger $trigger,
        CarbonImmutable $acceptedAt,
    ): void {
        $this->forgetQueue();
        $this->repair_instruction_id = $instructionId;
        $this->repair_release = $release;
        $this->attempt_id = $attemptId;
        $this->attempted_fingerprint = $this->fingerprint;
        $this->repair_trigger = $trigger;
        $this->repair_started_at = $acceptedAt;
        $this->repair_failure = null;
        $this->status = ProblemStatus::Fixing;
        $this->saveChange(ProblemTransitionType::Fixing);
    }

    /**
     * The repair failed: the occurrence opens again with the safe reason.
     */
    public function failRepair(string $reason): void
    {
        $this->repair_failure = $reason;
        $this->status = ProblemStatus::Open;
        $this->saveChange(ProblemTransitionType::Failed);
    }

    /**
     * Ends the occurrence as fixed or cleared; its subject may open a new one later.
     */
    public function close(ProblemStatus $status, string $reason, CarbonImmutable $now): void
    {
        $this->active_key = null;
        $this->status = $status;
        $this->closed_at = $now;
        $this->closed_reason = $reason;
        $transition = $status === ProblemStatus::Fixed ? ProblemTransitionType::Fixed : ProblemTransitionType::Cleared;
        $this->saveChange($transition);
    }

    /**
     * The owner handed the occurrence to an agent: the conversation it went to and the request that sent it; its message is
     * linked once it went out.
     */
    public function handOff(ActorReference $recipient, string $inboxId, string $requestKey): void
    {
        $this->recipient_type = $recipient->actorType();
        $this->recipient_id = $recipient->actorId();
        $this->inbox_id = $inboxId;
        $this->handoff_version = $this->version;
        $this->handoff_request_id = $requestKey;
        $this->saveChange(ProblemTransitionType::HandedOff);
    }

    /**
     * The handoff's message went out in the conversation; the recipient's read of it shows from now on.
     */
    public function linkHandoffMessage(string $messageId): void
    {
        $this->message_id = $messageId;
        $this->saveChange(ProblemTransitionType::HandedOff);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether this occurrence waits on the upgrade of that host to that release.
     */
    public function matchesRepair(string $hostId, string $release): bool
    {
        return $this->status === ProblemStatus::Fixing
            && $this->observation->subject->id === $hostId
            && $this->repair_release === $release;
    }

    public function isFixing(): bool
    {
        return $this->status === ProblemStatus::Fixing;
    }

    public function isOpen(): bool
    {
        return $this->status === ProblemStatus::Open;
    }

    /**
     * Whether the journal may try this fingerprint on its own: an open occurrence it has not tried in this state.
     */
    public function canFixAutomatically(): bool
    {
        return $this->status === ProblemStatus::Open && $this->attempted_fingerprint !== $this->fingerprint;
    }

    // ----------[ Transformers ]----------

    /**
     * The repair waiting to be claimed; none when nothing is queued.
     */
    public function queuedIntent(): ProblemRepairIntent|null
    {
        if ($this->queued_key === null || $this->queued_fingerprint === null || $this->queued_trigger === null) {
            return null;
        }

        return new ProblemRepairIntent($this->queued_key, $this->queued_fingerprint, $this->queued_trigger);
    }

    /**
     * The agent the problem was handed to; none before a handoff.
     */
    public function recipient(): ActorReference|null
    {
        if ($this->recipient_type === null || $this->recipient_id === null) {
            return null;
        }

        return ActorReference::fromStored($this->recipient_type, $this->recipient_id);
    }

    // ----------[ Answers ]----------

    /**
     * The conversation the problem already went to when a handoff request repeats the accepted one, by its key or by the
     * version it was sent from; none for any other request.
     */
    public function handoffInboxFor(string $requestKey, int $version): string|null
    {
        $isReplay = $this->handoff_request_id === $requestKey || $this->handoff_version === $version;

        if ($isReplay) {
            return $this->inbox_id;
        }

        return null;
    }

    // ----------[ Relations ]----------

    /**
     * The owners' ignores of this problem, each made on the fingerprint it had then.
     *
     * @return HasMany<ProblemIgnore, $this>
     */
    public function ignores(): HasMany
    {
        return $this->hasMany(ProblemIgnore::class);
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses an action taken on a version the owner no longer sees, or on a closed occurrence.
     *
     * @throws ProblemRefused
     */
    public function assertCurrent(int $version): void
    {
        if ($this->active_key === null || $this->version !== $version) {
            throw ProblemRefused::changed();
        }
    }

    // ----------[ Internals ]----------

    /**
     * Queues a repair for the scan to claim; it shows as Fixing from now on.
     */
    private function queueRepair(ProblemRepairIntent $intent): void
    {
        $this->queued_key = $intent->key;
        $this->queued_fingerprint = $intent->fingerprint;
        $this->queued_trigger = $intent->trigger;
        $this->status = ProblemStatus::Queued;
        $this->saveChange(ProblemTransitionType::Fixing);
    }

    private function record(ProblemObservation $observation): void
    {
        $this->observation = $observation;
        $this->fingerprint = $observation->fingerprint();
    }

    private function forgetQueue(): void
    {
        $this->queued_key = null;
        $this->queued_fingerprint = null;
        $this->queued_trigger = null;
    }

    private function saveChange(ProblemTransitionType $transition): void
    {
        $this->version++;
        $this->saveAndAssert();
        $this->raise(new ProblemChanged($this->id, $transition, $this->observation->title));
    }

    // ----------[ Queries ]----------

    /**
     * The occurrence, locked for update until the transaction ends; a missing one fails the read.
     */
    public static function lock(string $id): self
    {
        return self::findLockedById($id);
    }

    /**
     * The subject's active occurrence, locked for update; none when the subject has no open problem.
     */
    public static function lockActive(ProblemSubject $subject): self|null
    {
        return self::query()->activeFor($subject)->lockForUpdate()->first();
    }

    /**
     * The occurrence a signed host instruction repairs, locked for update; none when no repair placed it.
     */
    public static function lockByInstruction(string $instructionId): self|null
    {
        return self::query()->forRepairInstruction($instructionId)->lockForUpdate()->first();
    }

    // ----------[ Scopes ]----------

    /**
     * The occurrences of these subjects' active keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function ofActiveKeys(Builder $query, array $keys): void
    {
        $query->whereIn('active_key', $keys);
    }

    /**
     * The occurrences oldest first, by when each began.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function oldestFirst(Builder $query): void
    {
        $query->orderBy('since')->orderBy('id');
    }

    /**
     * The subject's active occurrence.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function activeFor(Builder $query, ProblemSubject $subject): void
    {
        $query->where('active_key', $subject->key());
    }

    /**
     * The occurrence a signed host instruction repairs.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function forRepairInstruction(Builder $query, string $instructionId): void
    {
        $query->where('repair_instruction_id', $instructionId);
    }

    /**
     * The occurrences still open, waiting or being fixed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query->whereNotNull('active_key');
    }

    /**
     * The occurrences that ended with this status.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function closedAs(Builder $query, ProblemStatus $status): void
    {
        $query->whereNull('active_key')->where('status', $status->value);
    }

    /**
     * The open occurrences of the type, neither queued nor being fixed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function openOfType(Builder $query, ProblemType $type): void
    {
        $query->open()->where('active_key', 'like', "{$type->value}:%");
    }

    /**
     * The occurrences still open: neither fixed, cleared nor ignored.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->where('status', ProblemStatus::Open->value);
    }

    /**
     * The occurrences the owner did not hide as they are now: an ignore holds only on the fingerprint it was made on.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function shownTo(Builder $query, ActorReference $owner): void
    {
        $query->whereDoesntHave('ignores', fn (Builder $ignore) => $ignore->madeBy($owner)->onTheProblemsFingerprint());
    }

    /**
     * The occurrences the owner hid as they are now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function hiddenFrom(Builder $query, ActorReference $owner): void
    {
        $query->whereHas('ignores', fn (Builder $ignore) => $ignore->madeBy($owner)->onTheProblemsFingerprint());
    }

    /**
     * The occurrences of this severity.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ofSeverity(Builder $query, ProblemSeverity $severity): void
    {
        $query->where('observation->severity', $severity->value);
    }

    /**
     * The occurrences waiting to be claimed or being fixed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inRepair(Builder $query): void
    {
        $query->whereIn('status', [ProblemStatus::Queued->value, ProblemStatus::Fixing->value]);
    }

    /**
     * The release problems whose host can take an upgrade now: reachable, unrevoked, awaiting none and running no
     * process; the host's release and the publication are checked again when the repair is placed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function onIdleHost(Builder $query): void
    {
        $query->whereExists(fn (QueryBuilder $hosts) => $hosts
            ->selectRaw('1')
            ->from('hosts')
            ->whereRaw('problems.active_key = ? || hosts.id', [ProblemType::HostRelease->value.':'])
            ->whereNull('hosts.revoked_at')
            ->whereNull('hosts.link_failure')
            ->whereNull('hosts.failing_since')
            ->whereNull('hosts.upgrade_release')
            ->whereNotExists(fn (QueryBuilder $processes) => $processes
                ->selectRaw('1')
                ->from('host_processes')
                ->whereColumn('host_processes.host_id', 'hosts.id')
                ->whereIn('host_processes.status', [
                    HostProcessStatus::Ordered->value,
                    HostProcessStatus::Running->value,
                ])));
    }

    /**
     * The occurrences closed at or after the time, or before it.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function closedSince(Builder $query, CarbonImmutable $time, bool $isBefore): void
    {
        $query->where('closed_at', $isBefore ? '<' : '>=', $time);
    }

    /**
     * The occurrences handed to this agent.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function handedTo(Builder $query, ActorReference $recipient): void
    {
        $query->where('recipient_type', $recipient->actorType())->where('recipient_id', $recipient->actorId());
    }

    /**
     * The occurrences handed over in this message.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withMessage(Builder $query, string $messageId): void
    {
        $query->where('message_id', $messageId);
    }

    /**
     * The occurrences whose repair waits to be claimed.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function awaitingRepair(Builder $query): void
    {
        $query->where('status', ProblemStatus::Queued->value);
    }

    /**
     * The newest occurrence first, as Open and Ignored list them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->orderByDesc('since')->orderByDesc('id');
    }

    /**
     * The latest closed first, as Cleared and Fixed for you list them.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestClosedFirst(Builder $query): void
    {
        $query->orderByDesc('closed_at')->orderByDesc('id');
    }
}
