<?php

declare(strict_types=1);

namespace Domain\Metrics\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ChildModel;
use Domain\Metrics\Models\Concerns\Api\MetricPointChangeRelationApi;
use Domain\Metrics\Resources\MetricPointChangeResource;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * What a point was before somebody corrected it.
 *
 * @property string $id
 * @property string $metric_id
 * @property string $point_id
 * @property string $actor_id
 * @property string $value
 * @property Carbon $at
 * @property int $offset_minutes
 * @property array<string, int|string> $labels
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Metric $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forPoints(list<string> $pointIds)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 *
 * @mixin \Eloquent
 */
#[Table('metric_point_changes')]
final class MetricPointChange extends ChildModel
{
    use BelongsToOneActor;
    use MetricPointChangeRelationApi;

    /**
     * @var string
     */
    protected $dateFormat = 'Y-m-d H:i:s.vP';

    /**
     * {@inheritDoc}
     *
     * @column labels array<string, int|string>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'at' => 'datetime',
            'labels' => 'json:unicode',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Keeps the point as it is before the actor corrects it.
     */
    public static function create(Metric $metric, MetricPoint $point, Actor $actor): self
    {
        $change = new self();

        $change->setMetric($metric);
        $change->setActor($actor);

        $change->point_id = $point->id;
        $change->value = $point->value;
        $change->at = $point->at;
        $change->offset_minutes = $point->offset_minutes;
        $change->labels = $point->labels;
        $change->version = $point->version;

        $change->save();

        return $change;
    }

    // ----------[ Relations ]----------

    /**
     * @return BelongsTo<Metric, $this>
     */
    #[Override]
    public function root(): BelongsTo
    {
        return $this->belongsTo(Metric::class, 'metric_id');
    }

    // ----------[ Getters ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MetricPointChangeResource
    {
        return MetricPointChangeResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the changes of the points.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $pointIds
     */
    #[Scope]
    protected function forPoints(Builder $query, array $pointIds): void
    {
        $query->whereIn('point_id', $pointIds);
    }
}
