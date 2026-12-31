<?php

declare(strict_types=1);

namespace Domain\Metrics\Models;

use App\Engine\Actors\Concerns\BelongsToOneActor;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Bus\Command;
use App\Engine\Domains\ChildModel;
use App\Engine\Domains\ModelQuery;
use App\Engine\Pruning\Attributes\KeepsNewest;
use App\Engine\Pruning\Contracts\Prunable;
use App\Engine\Pruning\Contracts\PrunedByCommand;
use Carbon\CarbonImmutable;
use Domain\Metrics\Commands\PruneMetricPoints\PruneMetricPointsCommand;
use Domain\Metrics\Dto\MetricLabels;
use Domain\Metrics\Dto\MetricSelection;
use Domain\Metrics\Dto\PointDraft;
use Domain\Metrics\Exceptions\MetricRefused;
use Domain\Metrics\Models\Concerns\Api\MetricPointRelationApi;
use Domain\Metrics\Resources\MetricPointResource;
use Domain\Metrics\Support\MetricMoment;
use Domain\Metrics\Support\MetricNumber;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One number at one moment with its labels, under a metric.
 *
 * @property string $id
 * @property string $metric_id
 * @property string $actor_id
 * @property string $value
 * @property Carbon $at
 * @property int $offset_minutes
 * @property bool $is_entry_time
 * @property array<string, int|string> $labels
 * @property string $labels_key
 * @property bool $is_fed
 * @property int $version
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Metric $root
 *
 * @method static \App\Engine\Domains\ModelQuery<static> atPlaces(list<\Domain\Metrics\Dto\PointDraft> $drafts)
 * @method static \App\Engine\Domains\ModelQuery<static> fed()
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> havingLabel(string $name)
 * @method static \App\Engine\Domains\ModelQuery<static> latestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> neverCorrected()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> selected(\Domain\Metrics\Dto\MetricSelection $selection)
 *
 * @mixin \Eloquent
 */
#[Table('metric_points')]
#[KeepsNewest(self::KEPT)]
final class MetricPoint extends ChildModel implements Prunable, PrunedByCommand
{
    use BelongsToOneActor;
    use MetricPointRelationApi;

    /**
     * The key of the setting that holds how many automatic numbers are kept.
     */
    public const string KEPT = 'metrics.automatic_points_kept';

    /**
     * How many are kept unless a user says otherwise.
     */
    public const int KEPT_DEFAULT = 100_000;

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
            'is_entry_time' => 'boolean',
            'is_fed' => 'boolean',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * Saves the numbers under the metric with one insert; gives the id of each in their order.
     *
     * @param  Metric  $metric
     * @param  Actor  $actor
     * @param  list<PointDraft>  $drafts
     * @param  bool  $isFed
     * @return list<string>
     */
    public static function createMany(Metric $metric, Actor $actor, array $drafts, bool $isFed): array
    {
        $rows = [];
        $ids = [];

        foreach ($drafts as $draft) {
            $point = new self();

            $point->id = $point->newUniqueId();

            $point->setMetric($metric);
            $point->setActor($actor);

            $point->value = $draft->value;
            $point->offset_minutes = intdiv($draft->at->getOffset(), 60);
            $point->is_entry_time = $draft->isEntryTime;

            $point->setAttribute('labels', (object) $draft->labels->values);

            $point->labels_key = $draft->labels->key();
            $point->is_fed = $isFed;
            $point->version = 1;

            $point->updateTimestamps();

            $rows[] = [
                ...$point->getAttributes(),
                'at' => $draft->storedAt(),
            ];

            $ids[] = $point->id;
        }

        new self()->newQuery()->insert($rows);

        return $ids;
    }

    // ----------[ Mutations ]----------

    /**
     * Reads what the draft says from now on, as a version of its own.
     */
    public function replaceWith(PointDraft $draft): void
    {
        $this->value = $draft->value;

        $this->setAttribute('at', $draft->at->utc());

        $this->offset_minutes = intdiv($draft->at->getOffset(), 60);
        $this->is_entry_time = false;

        $this->setAttribute('labels', (object) $draft->labels->values);

        $this->labels_key = $draft->labels->key();
        $this->version++;

        $this->save();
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
     * The numbers a feed sent that nobody corrected, the latest first.
     *
     * @return ModelQuery<self>
     */
    #[Override]
    public function prunable(): ModelQuery
    {
        return self::queryUnder(Metric::query())->fed()->neverCorrected()->latestFirst();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function pruneCommand(array $ids): Command
    {
        return new PruneMetricPointsCommand($ids);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MetricPointResource
    {
        return MetricPointResource::from($this);
    }

    /**
     * The moment of the number, in the offset it was given with.
     */
    public function moment(): CarbonImmutable
    {
        return $this->at->toImmutable()->utc()->setTimezone(MetricMoment::offsetOf($this->offset_minutes));
    }

    /**
     * The labels of the number.
     */
    public function labelValues(): MetricLabels
    {
        return MetricLabels::sorted((array) $this->labels);
    }

    /**
     * Whether the number reads as the draft says.
     */
    public function reads(PointDraft $draft): bool
    {
        return MetricNumber::sent($this->value) === MetricNumber::sent($draft->value)
            && $this->place() === $draft->place();
    }

    // ----------[ Asserts ]----------

    /**
     * Refuses a change written against another version than the number has.
     */
    public function assertVersion(int $version): void
    {
        if ($this->version !== $version) {
            throw MetricRefused::because('stale', [
                'point' => $this->id,
                'value' => (string) MetricNumber::sent($this->value),
                'version' => $this->version,
            ]);
        }
    }

    /**
     * Refuses a place where another number stands.
     */
    public function assertIs(MetricPoint $point): void
    {
        if ($this->id !== $point->id) {
            throw MetricRefused::because('place_occupied', ['point' => $this->id]);
        }
    }

    /**
     * What says which place the number stands at: its moment and its labels.
     */
    public function place(): string
    {
        return "{$this->at->utc()->format('Y-m-d H:i:s.vP')} {$this->labels_key}";
    }

    // ----------[ Scopes ]----------

    /**
     * Keeps the numbers at any of the places of the drafts.
     *
     * @param  Builder<self>  $query
     * @param  list<PointDraft>  $drafts
     */
    #[Scope]
    protected function atPlaces(Builder $query, array $drafts): void
    {
        $query->where(static function (Builder $places) use ($drafts): void {
            foreach ($drafts as $draft) {
                $places->orWhere(static function (Builder $place) use ($draft): void {
                    $place->where('at', $draft->storedAt())->where('labels_key', $draft->labels->key());
                });
            }
        });
    }

    /**
     * Keeps the numbers that have the label.
     *
     * @param  Builder<self>  $query
     * @param  string  $name
     */
    #[Scope]
    protected function havingLabel(Builder $query, string $name): void
    {
        $query->whereJsonContainsKey("labels->{$name}");
    }

    /**
     * Keeps the numbers of the selection.
     *
     * @param  Builder<self>  $query
     * @param  MetricSelection  $selection
     */
    #[Scope]
    protected function selected(Builder $query, MetricSelection $selection): void
    {
        if ($selection->labels->values !== []) {
            $query->whereJsonContains('labels', $selection->labels->values);
        }

        foreach ($selection->from as $from) {
            $query->where('at', '>=', $from->utc()->format(MetricMoment::STORED));
        }

        foreach ($selection->until as $until) {
            $query->where('at', '<', $until->utc()->format(MetricMoment::STORED));
        }
    }

    /**
     * Puts the latest moment first, and of one moment the number made last.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function latestFirst(Builder $query): void
    {
        $query->orderByDesc('at')->orderByDesc('id');
    }

    /**
     * Keeps the numbers a feed sent by itself.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function fed(Builder $query): void
    {
        $query->where('is_fed', true);
    }

    /**
     * Keeps the numbers nobody corrected.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function neverCorrected(Builder $query): void
    {
        $query->where('version', 1);
    }
}
