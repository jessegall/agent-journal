<?php

declare(strict_types=1);

namespace App\Engine\Setups\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Setups\Data\RecordSetupProgressData;
use App\Engine\Setups\Dto\CreateSetupRun;
use App\Engine\Setups\Enums\SetupRunChange;
use App\Engine\Setups\Enums\SetupRunStatus;
use App\Engine\Setups\Events\SetupRunMoved;
use App\Engine\Setups\Resources\SetupRunResource;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * How far an actor came through one setup: the stage it reached, and whether it is in progress, skipped, completed
 * or restarted.
 *
 * @property string $id
 * @property string $actor_id
 * @property string $setup
 * @property SetupRunStatus $status
 * @property int $stage
 * @property CarbonImmutable $status_changed_at
 * @property-read ClearableOption<string> $completed_at
 * @property-write string|Option<string>|\DateTimeInterface $completed_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorAndSetup(string $actorId, string $setup)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('setup_runs')]
final class SetupRun extends RootModel
{
    use BelongsToOneActor;

    /**
     * The values a new row starts with.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'stage' => 1,
        'status' => SetupRunStatus::InProgress,
        'completed_at' => None::class,
    ];

    /**
     * @return array<string, string>
     *
     * @column completed_at \App\Engine\Options\ClearableOption<string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'status' => SetupRunStatus::class,
            'stage' => 'integer',
            'status_changed_at' => 'immutable_datetime',
            'completed_at' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Creates the actor's run through the setup, at its first change.
     */
    public static function create(Actor $actor, CreateSetupRun $data): self
    {
        $run = new self();

        $run->setActor($actor);

        $run->fillFromData($data);

        $run->status_changed_at = Carbon::now()->toImmutable();

        $run->save();

        return $run;
    }

    /**
     * The run of a setup the actor never began, held in memory only.
     */
    public static function notStarted(string $actorId, string $setup): self
    {
        $run = new self();

        $run->actor_id = $actorId;
        $run->setup = $setup;
        $run->status = SetupRunStatus::NotStarted;
        $run->stage = 1;

        $run->completed_at->clear();

        $run->status_changed_at = Carbon::now()->toImmutable();

        return $run;
    }

    // ----------[ Mutations ]----------

    /**
     * Applies a change: a step reached moves an open or skipped run on, and a skip, a finish or a restart sets its
     * status. A step reached after the run was completed changes nothing.
     */
    public function updateWith(RecordSetupProgressData $data): void
    {
        match ($data->change) {
            SetupRunChange::Step => $this->reachStage($data->stage),
            SetupRunChange::Skip => $this->moveTo(SetupRunStatus::Skipped, $this->stage),
            SetupRunChange::Complete => $this->complete(),
            SetupRunChange::Restart => $this->moveTo(SetupRunStatus::Restarted, 1),
        };
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): SetupRunResource
    {
        return SetupRunResource::from($this);
    }

    /**
     * When the run was last completed; none while it never was.
     *
     * @return Option<CarbonImmutable>
     */
    public function lastCompletedAt(): Option
    {
        return $this->completed_at->map(CarbonImmutable::parse(...));
    }

    // ----------[ Internals ]----------

    /**
     * Moves an open or skipped run to the stage reached; a completed run stays as it is.
     */
    private function reachStage(int $stage): void
    {
        if ($this->status->is(SetupRunStatus::Completed)) {
            return;
        }

        $status = $this->status->is(SetupRunStatus::Skipped) ? SetupRunStatus::InProgress : $this->status;

        $this->moveTo($status, $stage);
    }

    /**
     * Marks the run completed now.
     */
    private function complete(): void
    {
        $this->completed_at = Carbon::now();

        $this->moveTo(SetupRunStatus::Completed, $this->stage);
    }

    /**
     * Saves the status and stage, and raises the change.
     */
    private function moveTo(SetupRunStatus $status, int $stage): void
    {
        if ($this->isStatusChanged($status)) {
            $this->status_changed_at = Carbon::now()->toImmutable();
        }

        $this->status = $status;
        $this->stage = $stage;

        $this->save();

        $this->raise(new SetupRunMoved($this->id, $status));
    }

    /**
     * Whether it is status changed.
     */
    private function isStatusChanged(SetupRunStatus $status): bool
    {
        return $status !== $this->status || ! $this->exists;
    }

    // ----------[ Scopes ]----------

    /**
     * The actor's run through one setup.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     * @param  string  $setup
     */
    #[Scope]
    protected function forActorAndSetup(Builder $query, string $actorId, string $setup): void
    {
        $query->where('actor_id', $actorId)->where('setup', $setup);
    }

    /**
     * Every run of one actor.
     *
     * @param  Builder<self>  $query
     * @param  string  $actorId
     */
    #[Scope]
    protected function forActor(Builder $query, string $actorId): void
    {
        $query->where('actor_id', $actorId);
    }
}
