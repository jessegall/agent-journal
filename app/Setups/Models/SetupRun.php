<?php

declare(strict_types=1);

namespace App\Setups\Models;

use App\Actors\ActorReference;
use App\Mcp\Concerns\BoundedReads;
use App\Mcp\Concerns\Linkable;
use App\Records\Contracts\ReadableModel;
use App\Setups\Dtos\Support\SetupStep;
use App\Setups\Enums\SetupStatus;
use App\Setups\Events\SetupChanged;
use App\Setups\Exceptions\SetupRefused;
use App\Setups\Resources\SetupRunResource;
use App\Support\Eloquent\BelongsToOneActor;
use App\Support\Eloquent\Concerns\InsertsAbsentRecords;
use App\Support\Eloquent\JournalModel;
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
 * @property string|null $wait_id
 * @property CarbonImmutable $created_at
 * @property CarbonImmutable $updated_at
 *
 * @mixin \Eloquent
 */
#[Table('setup_runs')]
final class SetupRun extends JournalModel implements ReadableModel
{
    use BelongsToOneActor;
    use BoundedReads;
    use InsertsAbsentRecords;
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
     * Offers the setup to the owner at its first step; a setup the owner already has keeps its run.
     */
    public static function create(ActorReference $owner, string $setupKey, string $firstStep): void
    {
        $run = new self();
        $run->belongTo($owner);
        $run->setup_key = $setupKey;
        $run->step_key = $firstStep;
        $run->status = SetupStatus::Open;
        $run->revision = 1;
        $run->generation = 1;

        if ($run->insertIfAbsent()) {
            $run->raise(new SetupChanged($run->id, $run->revision));
        }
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

    // ----------[ Transformers ]----------

    /**
     * The row as its one Resource, the value it is sent out as.
     */
    public function asResource(): SetupRunResource
    {
        return SetupRunResource::from($this);
    }

    // ----------[ Answers ]----------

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
        if ($this->revision !== $revision) {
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
        if ($this->step_key !== $current->key || ! $current->isLast) {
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

    // ----------[ Queries ]----------

    /**
     * The acting owner's run.
     */
    public static function findOfOwner(string $id): self
    {
        return self::query()->whereKey($id)->firstOrFail();
    }

    /**
     * The acting owner's run, locked for its change.
     */
    public static function findOfOwnerLocked(string $id): self
    {
        return self::query()->whereKey($id)->lockForUpdate()->firstOrFail();
    }

    /**
     * The keys of the setups the acting owner already has a run of.
     *
     * @return list<string>
     */
    public static function resolveSetupKeysOfOwner(): array
    {
        return array_values(self::query()->limit(self::MOST_SETUPS)->pluck('setup_key')->all());
    }

    /**
     * The ids of the acting owner's runs still open, neither set aside nor finished, in the order the Setups list shows.
     *
     * @return list<string>
     */
    public static function resolveOpenRunIdsOfOwner(): array
    {
        $runs = self::query()->stillOpen()->inSetupOrder()->limit(self::MOST_SETUPS);

        return array_values($runs->pluck('id')->all());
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
     * Runs neither set aside nor finished.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function stillOpen(Builder $query): void
    {
        $query->where('status', SetupStatus::Open);
    }
}
