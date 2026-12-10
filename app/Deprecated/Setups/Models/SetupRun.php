<?php

declare(strict_types=1);

namespace App\Deprecated\Setups\Models;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Mcp\Concerns\Linkable;
use App\Deprecated\Models\Support\Attributes\ResolverNarrowing;
use App\Deprecated\Models\Support\BelongsToOneActor;
use App\Deprecated\Models\Support\Contracts\RootModel;
use App\Deprecated\Models\Support\JournalModel;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Setups\Dtos\Support\SetupStep;
use App\Deprecated\Setups\Enums\SetupStatus;
use App\Deprecated\Setups\Events\SetupChanged;
use App\Deprecated\Setups\Exceptions\SetupRefused;
use App\Deprecated\Setups\Resources\SetupRunResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * The owner's run of one setup: the step it is at, whether it is open, set aside or finished, and a revision that
 * counts every change, so a page acting on an older revision is refused.
 *
 * @property string $id
 * @property string $actor_type
 * @property string $actor_id
 * @property string $setup_key
 * @property string $step_key
 * @property SetupStatus $status
 * @property int $revision
 * @property int $generation
 * @property CarbonImmutable|null $last_active_at
 * @property CarbonImmutable|null $restarted_at
 * @property CarbonImmutable|null $dismissed_at
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property string|null $wait_id
 * @property-read RecordMetadata $record_metadata
 *
 * @mixin \Eloquent
 *
 * @deprecated
 */
#[Table('setup_runs')]
final class SetupRun extends JournalModel implements RootModel
{
    use BelongsToOneActor;
    use Linkable;

    /**
     * The most setups the journal offers one owner.
     */
    public const int MOST_SETUPS = 100;

    protected function casts(): array
    {
        return [
            'status' => SetupStatus::class,
            'revision' => 'integer',
            'generation' => 'integer',
            'last_active_at' => 'immutable_datetime',
            'restarted_at' => 'immutable_datetime',
            'dismissed_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Offers the setup to the owner at its first step. The caller has asked that the owner has no run of it yet.
     */
    public static function create(ActorReference $owner, string $setupKey, string $firstStep): void
    {
        $run = new self();
        $run->openRun($owner, $setupKey, $firstStep);

        $run->saveAndAssert();

        $run->raise(new SetupChanged($run->id, $run->revision));
    }

    // ----------[ Mutations ]----------

    /**
     * The owner opens the run: a run set aside opens again at the step it held.
     *
     * @throws SetupRefused when the run is finished, which only a restart opens again
     */
    public function open(): void
    {
        $this->assertNotCompleted();
        $this->status = SetupStatus::Open;
        $this->dismissed_at = null;
        $this->last_active_at = CarbonImmutable::now();
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SetupChanged($this->id, $this->revision));
    }

    /**
     * The owner's choice moved the open run to another step.
     *
     * @throws SetupRefused when the run is not open
     */
    public function enter(string $stepKey): void
    {
        $this->assertOpen();
        $this->step_key = $stepKey;
        $this->wait_id = null;
        $this->last_active_at = CarbonImmutable::now();
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SetupChanged($this->id, $this->revision));
    }

    /**
     * The open run's step now waits on the request given, such as the folder report a one-time command asked for; a
     * new request replaces the one it waited on before.
     *
     * @throws SetupRefused when the run is not open
     */
    public function waitOn(string $requestId): void
    {
        $this->assertOpen();
        $this->wait_id = $requestId;
        $this->last_active_at = CarbonImmutable::now();
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SetupChanged($this->id, $this->revision));
    }

    /**
     * The owner sets the open run aside; it keeps its step for when it is started again.
     *
     * @throws SetupRefused when the run is not open
     */
    public function dismiss(): void
    {
        $this->assertOpen();
        $this->status = SetupStatus::Dismissed;
        $this->dismissed_at = CarbonImmutable::now();
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SetupChanged($this->id, $this->revision));
    }

    /**
     * The owner starts the setup over from its first step; when it last finished stays known.
     */
    public function restart(string $firstStep): void
    {
        $this->resetForRestart($firstStep);
        $this->saveAndAssert();
        $this->raise(new SetupChanged($this->id, $this->revision));
    }

    /**
     * The owner finished the setup from its last step.
     *
     * @throws SetupRefused when the run is not open, or the step it is at is not the last
     */
    public function complete(SetupStep $current): void
    {
        $this->assertOpen();
        $this->assertAtLastStep($current);
        $this->status = SetupStatus::Completed;
        $this->completed_at = CarbonImmutable::now();
        $this->restarted_at = null;
        $this->revision++;
        $this->saveAndAssert();
        $this->raise(new SetupChanged($this->id, $this->revision));
    }

    // ----------[ Getters ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SetupRunResource
    {
        return SetupRunResource::from($this);
    }

    /**
     * The request the run's step waits on.
     *
     * @throws SetupRefused when the step waits on nothing yet
     */
    public function awaitedRequestId(): string
    {
        $this->assertWaiting();

        return $this->wait_id;
    }

    // ----------[ Asserts ]----------

    /**
     * @throws SetupRefused when the page acted on an older revision of the run
     */
    public function assertRevision(int $revision): void
    {
        if (! $this->matchesRevision($revision)) {
            throw SetupRefused::changedMeanwhile();
        }
    }

    /**
     * @phpstan-assert !null $this->wait_id
     *
     * @throws SetupRefused when the run's step waits on nothing yet
     */
    public function assertWaiting(): void
    {
        if ($this->wait_id === null) {
            throw SetupRefused::nothingAwaited();
        }
    }

    /**
     * @throws SetupRefused when the run is finished, which only a restart opens again
     */
    private function assertNotCompleted(): void
    {
        if ($this->status === SetupStatus::Completed) {
            throw SetupRefused::notOpen();
        }
    }

    /**
     * @throws SetupRefused when the run is not at the step given, or that step is not the setup's last
     */
    private function assertAtLastStep(SetupStep $current): void
    {
        if (! $this->isAtLastStep($current)) {
            throw SetupRefused::finishUnavailable();
        }
    }

    /**
     * @throws SetupRefused when the run is not open
     */
    private function assertOpen(): void
    {
        if ($this->status !== SetupStatus::Open) {
            throw SetupRefused::notOpen();
        }
    }

    // ----------[ Internals ]----------

    private function openRun(ActorReference $owner, string $setupKey, string $firstStep): void
    {
        $this->belongTo($owner);
        $this->setup_key = $setupKey;
        $this->step_key = $firstStep;
        $this->status = SetupStatus::Open;
        $this->revision = 1;
        $this->generation = 1;
    }

    private function resetForRestart(string $firstStep): void
    {
        $this->status = SetupStatus::Open;
        $this->step_key = $firstStep;
        $this->wait_id = null;
        $this->generation++;
        $this->restarted_at = CarbonImmutable::now();
        $this->dismissed_at = null;
        $this->last_active_at = $this->restarted_at;
        $this->revision++;
    }

    // ----------[ Scopes ]----------

    /**
     * Runs in the order the Setups list shows them: by their setup's key.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inSetupOrder(Builder $query): void
    {
        $query->orderBy('setup_key');
    }

    /**
     * The open runs in setup order, at most as many as there are setups.
     *
     * @param  Builder<self>  $query
     */
    #[Scope, ResolverNarrowing]
    protected function openInSetupOrder(Builder $query): void
    {
        $query->stillOpen()->inSetupOrder()->limit(self::MOST_SETUPS);
    }

    /**
     * Runs neither set aside nor finished.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillOpen(Builder $query): void
    {
        $query->where('status', SetupStatus::Open);
    }

    private function matchesRevision(int $revision): bool
    {
        return $this->revision === $revision;
    }

    private function isAtLastStep(SetupStep $current): bool
    {
        return $this->step_key === $current->key && $current->isLast;
    }
}
