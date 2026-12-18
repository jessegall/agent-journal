<?php

declare(strict_types=1);

namespace Domain\Projects\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Domains\RootModel;
use App\Engine\Sessions\Models\DriverRun;
use Domain\Projects\Models\Concerns\Api\ProjectRunCheckoutRelationApi;
use Domain\Projects\Resources\ProjectRunCheckoutResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * The exact checkout a run mounted: its project, the storage and its generation, the source, and a digest of the mount,
 * kept for the run after its actor moves to another checkout.
 *
 * @property string $id
 * @property string $project_id
 * @property string $driver_run_id
 * @property string $actor_id
 * @property string $checkout_id
 * @property string $storage_id
 * @property string $storage_generation
 * @property string $source_id
 * @property string $mount_digest
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read ProjectCheckout $checkout
 * @property-read DriverRun $driverRun
 * @property-read Project $project
 *
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> ofActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> ofActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> ofRun(string $runId)
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('project_run_checkouts')]
final class ProjectRunCheckout extends RootModel
{
    use BelongsToOneActor;
    use ProjectRunCheckoutRelationApi;

    // ----------[ Constructors ]----------

    /**
     * The record of the checkout the run mounted.
     */
    public static function create(ProjectCheckout $checkout, DriverRun $run): self
    {
        $entry = new self();

        $entry->project_id = $checkout->project_id;
        $entry->driver_run_id = $run->id;
        $entry->actor_id = $run->actor_id;
        $entry->checkout_id = $checkout->id;
        $entry->storage_id = $checkout->storage_id;
        $entry->storage_generation = $checkout->generation;
        $entry->source_id = $checkout->source_id;
        $entry->mount_digest = $checkout->mountDigest();

        $entry->save();

        return $entry;
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): ProjectRunCheckoutResource
    {
        return ProjectRunCheckoutResource::from($this);
    }

    // ----------[ Relations ]----------

    /**
     * The checkout the run mounted.
     *
     * @return BelongsTo<ProjectCheckout, $this>
     */
    public function checkout(): BelongsTo
    {
        return $this->belongsTo(ProjectCheckout::class, 'checkout_id');
    }

    /**
     * The project of the project run checkout.
     *
     * @return BelongsTo<Project, $this>
     */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /**
     * The driver run of the project run checkout.
     *
     * @return BelongsTo<DriverRun, $this>
     */
    public function driverRun(): BelongsTo
    {
        return $this->belongsTo(DriverRun::class);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the record of the run.
     *
     * @param  Builder<self>  $query
     * @param  string  $runId
     */
    #[Scope]
    protected function ofRun(Builder $query, string $runId): void
    {
        $query->where('driver_run_id', $runId);
    }
}
