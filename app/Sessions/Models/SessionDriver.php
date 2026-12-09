<?php

declare(strict_types=1);

namespace App\Sessions\Models;

use App\Agents\Models\AgentSession;
use App\Mcp\Concerns\Linkable;
use App\Models\Support\JournalModel;
use App\Records\RecordMetadata;
use App\Sessions\Concerns\BelongsToSession;
use App\Sessions\Contracts\SessionRecord;
use App\Sessions\Enums\DriverLifecycle;
use App\Sessions\Events\ProviderSessionRecoveryChosen;
use App\Sessions\Events\SessionDriverRecorded;
use App\Sessions\Resources\SessionDriverResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;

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
 * @property CarbonImmutable|null $recovery_chosen_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read RecordMetadata $record_metadata
 * @property-read AgentSession $session
 *
 * @mixin \Eloquent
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
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lifecycle' => DriverLifecycle::class,
            'idle_due_at' => 'immutable_datetime',
            'recovery_chosen_at' => 'immutable_datetime',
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
        $this->idle_due_at = null;
        $this->settleAs(DriverLifecycle::Starting);
    }

    /**
     * The generation's provider reads its stdio, in the session it resumes under this id.
     */
    public function markReady(string $resumeId): void
    {
        $this->resume_id = $resumeId;
        $this->idle_due_at = CarbonImmutable::now()->addMinutes(self::IDLE_MINUTE_LIMIT);
        $this->settleAs(DriverLifecycle::Ready);
    }

    /**
     * The turn runs on the ready driver; nothing evicts it while it does.
     */
    public function beginTurn(string $turnId): void
    {
        $this->active_turn_id = $turnId;
        $this->idle_due_at = null;
        $this->settleAs(DriverLifecycle::Busy);
    }

    /**
     * The turn settled; the driver waits for the next one until its idle time runs out.
     */
    public function finishTurn(): void
    {
        $this->active_turn_id = null;
        $this->idle_due_at = CarbonImmutable::now()->addMinutes(self::IDLE_MINUTE_LIMIT);
        $this->settleAs(DriverLifecycle::Ready);
    }

    /**
     * The generation's provider is gone; a later turn starts a new generation.
     */
    public function stop(): void
    {
        $this->active_turn_id = null;
        $this->idle_due_at = null;
        $this->settleAs(DriverLifecycle::Stopped);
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

    // ----------[ Internals ]----------

    private function chooseRecovery(bool $isNewProviderSession): void
    {
        $this->recovery_chosen_at = CarbonImmutable::now();
        $this->saveAndAssert();
        $this->raise(new ProviderSessionRecoveryChosen($this->session_id, $isNewProviderSession));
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
}
