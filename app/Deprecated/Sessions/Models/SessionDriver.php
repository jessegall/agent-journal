<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sessions\Concerns\BelongsToSession;
use App\Deprecated\Sessions\Contracts\SessionRecord;
use App\Deprecated\Sessions\Enums\DriverLifecycle;
use App\Deprecated\Sessions\Events\ProviderSessionRecoveryChosen;
use App\Deprecated\Sessions\Events\SessionDriverRecorded;
use App\Deprecated\Sessions\Resources\SessionDriverResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A session's kept driver: the one provider process that runs the session's turns between them, in its container. A
 * generation is one start of it; the session the provider resumes is kept across generations, so a later start goes on
 * where the last one stopped.
 *
 * @property string $id
 * @property string $session_id
 * @property string $generation
 * @property DriverLifecycle $lifecycle
 * @property string|null $resume_id
 * @property string|null $active_turn_id
 * @property CarbonImmutable|null $idle_due_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $recovery_chosen_at
 * @property CarbonImmutable|null $idle_since
 * @property CarbonImmutable|null $removal_due_at
 * @property int $removal_attempts
 * @property-read AgentSession $agentSession
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
final class SessionDriver extends JournalModel implements SessionRecord
{
    use BelongsToSession;
    use Linkable;

    /**
     * The minutes a ready driver waits for its next turn before it is stopped.
     */
    public const int IDLE_MINUTE_LIMIT = 15;

    /**
     * The most seconds a failed removal of a stopping driver's container waits before it is tried again.
     */
    private const int MOST_REMOVAL_WAIT_SECONDS = 300;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lifecycle' => DriverLifecycle::class,
            'idle_since' => 'immutable_datetime',
            'idle_due_at' => 'immutable_datetime',
            'recovery_chosen_at' => 'immutable_datetime',
            'removal_due_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The session's first kept driver, starting its first generation.
     */
    public static function create(AgentSession $session, string $generation): self
    {
        $driver = new self();
        $driver->session_id = $session->id;
        $driver->startGeneration($generation);

        return $driver;
    }

    // ----------[ Mutations ]----------

    /**
     * A new generation of the driver starts; the session the provider resumes is kept, so the new process goes on
     * with it.
     */
    public function startGeneration(string $generation): void
    {
        $this->generation = $generation;
        $this->active_turn_id = null;
        $this->clearIdleDeadline();
        $this->settleAs(DriverLifecycle::Starting);
    }

    /**
     * The generation's provider reads its stdio, in the session it resumes under this id.
     */
    public function markReady(string $resumeId): void
    {
        $this->resume_id = $resumeId;
        $this->startIdling();
        $this->settleAs(DriverLifecycle::Ready);
    }

    /**
     * The turn runs on the ready driver; nothing evicts it while it does.
     */
    public function beginTurn(string $turnId): void
    {
        $this->active_turn_id = $turnId;
        $this->clearIdleDeadline();
        $this->settleAs(DriverLifecycle::Busy);
    }

    /**
     * The turn settled; the driver waits for the next one until its idle time runs out.
     */
    public function finishTurn(): void
    {
        $this->active_turn_id = null;
        $this->startIdling();
        $this->settleAs(DriverLifecycle::Ready);
    }

    /**
     * The generation's provider is gone; a later turn starts a new generation.
     */
    public function stop(): void
    {
        $this->active_turn_id = null;
        $this->clearIdleDeadline();
        $this->settleAs(DriverLifecycle::Stopping);
    }

    /**
     * Docker confirmed the stopping generation's container gone, so the stop is complete.
     */
    public function confirmRemoved(): void
    {
        $this->removal_due_at = null;
        $this->removal_attempts = 0;
        $this->settleAs(DriverLifecycle::Stopped);
    }

    /**
     * Docker could not remove the stopping generation's container; it is tried again later, waiting twice as long
     * after each failure, up to five minutes.
     */
    public function deferRemoval(): void
    {
        $this->removal_attempts++;
        $exponent = min($this->removal_attempts, 9);
        $waitSeconds = min(2 ** $exponent, self::MOST_REMOVAL_WAIT_SECONDS);
        $this->removal_due_at = CarbonImmutable::now()->addSeconds($waitSeconds);
        $this->saveAndAssert();
    }

    /**
     * The owner chose to resume the same provider session once more, after the provider refused it.
     */
    public function retryProviderSession(): void
    {
        $this->chooseRecovery(false);
    }

    /**
     * The owner chose a new provider session in place of the one the provider refused: the next generation starts
     * one instead of resuming.
     */
    public function startNewProviderSession(): void
    {
        $this->resume_id = null;
        $this->chooseRecovery(true);
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the generation is the session's and still starting.
     */
    public function isStartingIn(string $generation): bool
    {
        return $this->generation === $generation && $this->lifecycle === DriverLifecycle::Starting;
    }

    /**
     * Whether the generation is the session's and still runs: starting, ready or in a turn.
     */
    public function isRunningIn(string $generation): bool
    {
        return $this->generation === $generation && $this->lifecycle->isRunning();
    }

    /**
     * Whether a generation was told to stop and its container is not yet confirmed gone, so no new one may start.
     */
    public function isStopping(): bool
    {
        return $this->lifecycle === DriverLifecycle::Stopping;
    }

    /**
     * Whether the generation is the session's and was told to stop while its container is not yet confirmed gone.
     */
    public function isStoppingIn(string $generation): bool
    {
        return $this->generation === $generation && $this->lifecycle === DriverLifecycle::Stopping;
    }

    /**
     * Whether the generation can take a turn now.
     */
    public function isReadyIn(string $generation): bool
    {
        return $this->generation === $generation && $this->lifecycle === DriverLifecycle::Ready;
    }

    /**
     * Whether the driver waits for a turn past its idle deadline at the moment; at the deadline itself it is past.
     */
    public function isIdleDueAt(CarbonImmutable $moment): bool
    {
        return $this->lifecycle === DriverLifecycle::Ready && $this->idle_due_at?->lessThanOrEqualTo($moment) === true;
    }

    /**
     * Whether the generation still waits, untouched, for the turn its idle deadline was set for, and that deadline has
     * come: a turn since, a later deadline or another generation keeps it.
     *
     * @param  string  $deadline  the idle deadline the stop was scheduled for, as ISO 8601
     */
    public function isIdlePast(string $generation, string $deadline, CarbonImmutable $moment): bool
    {
        $scheduled = CarbonImmutable::parse($deadline);
        $isSameDeadline = $this->idle_due_at?->equalTo($scheduled) === true;

        return $this->isReadyIn($generation) && $isSameDeadline && $this->isIdleDueAt($moment);
    }

    /**
     * Whether the generation runs this turn.
     */
    public function runsTurn(string $generation, string $turnId): bool
    {
        return $this->generation === $generation && $this->active_turn_id === $turnId;
    }

    // ----------[ Getters ]----------

    /**
     * The record as its one Resource, the value it is sent out as.
     */
    public function asResource(): SessionDriverResource
    {
        return SessionDriverResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<AgentSession, $this>
     */
    public function agentSession(): BelongsTo
    {
        return $this->belongsTo(AgentSession::class, 'session_id');
    }

    // ----------[ Internals ]----------

    private function chooseRecovery(bool $isNewProviderSession): void
    {
        $this->recovery_chosen_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ProviderSessionRecoveryChosen($this->session_id, $isNewProviderSession));
    }

    /**
     * The driver waits for its next turn from now, until its idle time runs out.
     */
    private function startIdling(): void
    {
        $now = CarbonImmutable::now();
        $this->idle_since = $now;
        $this->idle_due_at = $now->addMinutes(self::IDLE_MINUTE_LIMIT);
    }

    private function clearIdleDeadline(): void
    {
        $this->idle_since = null;
        $this->idle_due_at = null;
    }

    private function settleAs(DriverLifecycle $lifecycle): void
    {
        $this->lifecycle = $lifecycle;
        $this->saveAndAssert();
        $this->raise(new SessionDriverRecorded($this->session_id, $this->generation, $lifecycle));
    }

    // ----------[ Scopes ]----------

    /**
     * Drivers whose generation runs: starting, ready or in a turn.
     */
    #[Scope]
    protected function running(Builder $query): void
    {
        $query->whereIn('lifecycle', DriverLifecycle::runningValues());
    }

    /**
     * Drivers told to stop whose container removal is due now: never tried, or waited out after a failed try.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function removalDue(Builder $query): void
    {
        $now = CarbonImmutable::now();

        $query->where('lifecycle', DriverLifecycle::Stopping)->where(
            static fn (Builder $due) => $due->whereNull('removal_due_at')->orWhere('removal_due_at', '<=', $now),
        );
    }

    /**
     * Drivers that wait for a turn and whose idle deadline came by now; at the deadline itself they are due.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function idleDue(Builder $query): void
    {
        $now = CarbonImmutable::now();

        $query->where('lifecycle', DriverLifecycle::Ready)->where('idle_due_at', '<=', $now);
    }
}
