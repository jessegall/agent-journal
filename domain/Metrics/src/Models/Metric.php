<?php

declare(strict_types=1);

namespace Domain\Metrics\Models;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Domains\ModelQuery;
use App\Engine\Domains\RootModel;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\Attributes\ListedByOwner;
use App\Engine\Records\Attributes\ReloadSignal;
use App\Engine\Records\Concerns\TransfersToActor;
use App\Engine\Records\Contracts\TransferableRecord;
use App\Http\Data\ListPageItemData;
use App\Http\Data\RecordActionsData;
use App\Http\Pages\Contracts\ActionableRecord;
use App\Http\Pages\Contracts\ListedRecord;
use Carbon\CarbonImmutable;
use Domain\Metrics\Data\MetricActionsData;
use Domain\Metrics\Data\MetricListItemData;
use Domain\Metrics\Dto\MetricSelection;
use Domain\Metrics\Dto\MetricSummary;
use Domain\Metrics\Dto\PointCorrection;
use Domain\Metrics\Dto\PointDraft;
use Domain\Metrics\Events\MetricCreated;
use Domain\Metrics\Events\MetricDeleted;
use Domain\Metrics\Events\MetricEvent;
use Domain\Metrics\Events\MetricMoved;
use Domain\Metrics\Events\MetricPointCorrected;
use Domain\Metrics\Events\MetricPointDeleted;
use Domain\Metrics\Events\MetricPointsPruned;
use Domain\Metrics\Events\MetricPointsStored;
use Domain\Metrics\Models\Concerns\Api\MetricRelationApi;
use Domain\Metrics\Resources\MetricResource;
use Domain\Metrics\Support\MetricKey;
use Domain\Metrics\Support\MetricMoment;
use Domain\Metrics\Support\MetricProjectNames;
use Illuminate\Container\Container;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Override;

/**
 * A name numbers are kept under. The root of the Metrics domain.
 *
 * @property string $id
 * @property string $actor_id
 * @property ClearableOption<string> $project_id
 * @property string $name
 * @property string $name_key
 * @property string $close_key
 * @property ClearableOption<string> $unit
 * @property ClearableOption<string> $pruned_through
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, MetricPointChange> $corrections
 * @property-read int|null $corrections_count
 * @property-read MetricPoint|null $latestPoint
 * @property-read Collection<int, MetricPoint> $points
 * @property-read int|null $points_count
 *
 * @method static \App\Engine\Domains\ModelQuery<static> byName()
 * @method static \App\Engine\Domains\ModelQuery<static> closeTo(string $closeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> forActor(\App\Engine\Actors\Contracts\Actor $actor)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorId(string $actorId)
 * @method static \App\Engine\Domains\ModelQuery<static> forActorIds(list<string> $actorIds)
 * @method static \App\Engine\Domains\ModelQuery<static> forProject(string $projectId)
 * @method static \App\Engine\Domains\ModelQuery<static> matching(string $words, string $closeKey)
 * @method static \App\Engine\Domains\ModelQuery<static> named(string $key)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> withListValues()
 * @method static \App\Engine\Domains\ModelQuery<static> withNameKeys(list<string> $keys)
 * @method static \App\Engine\Domains\ModelQuery<static> withoutProject()
 *
 * @mixin \Eloquent
 */
#[ListedByOwner]
#[ReloadSignal(MetricEvent::class)]
#[Table('metrics')]
final class Metric extends RootModel implements ActionableRecord, ListedRecord, TransferableRecord
{
    use MetricRelationApi;
    use TransfersToActor;

    /**
     * The name of the project the metric is kept with, once it was read; none for a metric without one.
     *
     * @var Option<string>
     */
    private Option $projectName;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'project_id' => ClearableOption::class,
            'unit' => ClearableOption::class,
            'pruned_through' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * A new metric of the project or outside every one.
     *
     * @param  Actor  $actor
     * @param  string  $name
     * @param  Option<string>  $projectId
     * @param  Option<string>  $unit
     * @return self
     */
    public static function create(
        Actor $actor,
        string $name,
        Option $projectId = new None(),
        Option $unit = new None(),
    ): self {
        $metric = new self();

        $metric->setActor($actor);

        $metric->name = $name;
        $metric->name_key = MetricKey::of($name);
        $metric->close_key = MetricKey::closeTo($name);
        $metric->project_id = $projectId->getOrElse(null);
        $metric->unit = $unit->getOrElse(null);

        $metric->save();

        $metric->raise(new MetricCreated($metric->id));

        return $metric;
    }

    // ----------[ Mutations ]----------

    /**
     * Saves the numbers in one write; gives the id of each in their order.
     *
     * @param  Actor  $actor
     * @param  list<PointDraft>  $drafts
     * @param  bool  $isFed  whether a feed sends them by itself
     * @return list<string>
     */
    public function addPoints(Actor $actor, array $drafts, bool $isFed): array
    {
        $ids = MetricPoint::createMany($this, $actor, $drafts, $isFed);

        $this->raise(new MetricPointsStored($this->id));

        return $ids;
    }

    /**
     * Corrects one number, keeping what it was; nothing changes when it reads so already. Refused when somebody changed
     * it since the version the writer saw, and for a place where another number stands.
     *
     * @param  Actor  $actor
     * @param  PointCorrection  $correction
     * @return MetricPoint
     */
    public function correctPoint(Actor $actor, PointCorrection $correction): MetricPoint
    {
        $point = $this->getPoint($correction->pointId);

        $point->assertVersion($correction->version);

        $labels = $correction->labels->getOrElse($point->labelValues());
        $at = $correction->at->getOrElse($point->moment());
        $draft = new PointDraft($correction->value, $at, false, $labels);

        if ($point->reads($draft)) {
            return $point;
        }

        foreach ($this->pointsAt([$draft]) as $standing) {
            $standing->assertIs($point);
        }

        $this->createCorrection($point, $actor);

        $point->replaceWith($draft);

        $this->raise(new MetricPointCorrected($this->id));

        return $point;
    }

    /**
     * Deletes one number and its changes; refused when somebody changed it since the version the writer saw.
     */
    public function deletePoint(string $pointId, int $version): void
    {
        $point = $this->getPoint($pointId);

        $point->assertVersion($version);

        $point->delete();

        $this->raise(new MetricPointDeleted($this->id));
    }

    /**
     * Keeps the metric with the project from now on, or without one.
     *
     * @param  Option<string>  $projectId
     */
    public function moveTo(Option $projectId = new None()): void
    {
        $this->project_id = $projectId->getOrElse(null);

        $this->save();

        $this->raise(new MetricMoved($this->id));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function delete(): bool
    {
        $deleted = (bool) parent::delete();

        $this->raise(new MetricDeleted($this->id));

        return $deleted;
    }

    /**
     * Supplies the name of the project from a read for many metrics.
     *
     * @param  Option<string>  $name
     */
    public function withProjectName(Option $name = new None()): void
    {
        $this->projectName = $name;
    }

    /**
     * Removes the pruned numbers and keeps the latest moment that lost one.
     *
     * @param  Collection<int, MetricPoint>  $points
     */
    public function prunePoints(Collection $points): void
    {
        $this->points()->whereKey($points->modelKeys())->delete();

        $moments = $points->map(static fn (MetricPoint $point): string => $point->at->utc()->format(MetricMoment::STORED));

        $this->pruned_through = collect([...$moments, ...$this->pruned_through])->max();

        $this->save();

        $this->raise(new MetricPointsPruned($this->id));
    }

    // ----------[ Relations ]----------

    /**
     * The numbers kept under the metric.
     *
     * @return HasMany<MetricPoint, $this>
     */
    public function points(): HasMany
    {
        return $this->hasMany(MetricPoint::class);
    }

    /**
     * What numbers of the metric read before they were corrected.
     *
     * @return HasMany<MetricPointChange, $this>
     */
    public function corrections(): HasMany
    {
        return $this->hasMany(MetricPointChange::class);
    }

    /**
     * The number of the latest moment.
     *
     * @return HasOne<MetricPoint, $this>
     */
    public function latestPoint(): HasOne
    {
        return $this->hasOne(MetricPoint::class)->ofMany([
            'at' => 'max',
            'id' => 'max',
        ]);
    }

    // ----------[ Getters ]----------

    /**
     * The name of the project the metric is kept with; none for a metric without one.
     *
     * @return Option<string>
     */
    public function findProjectName(): Option
    {
        if (! isset($this->projectName)) {
            /**
             * @var Collection<int, Metric> $metrics
             */
            $metrics = new Collection([$this]);

            Container::getInstance()->make(MetricProjectNames::class)->load($metrics);
        }

        return $this->projectName;
    }

    /**
     * The metric as an item of the metrics list, linking to its page.
     */
    #[Override]
    public function toListItem(): ListPageItemData
    {
        return MetricListItemData::from($this);
    }

    /**
     * The metric's actions, the same in its list item's menu and on its page.
     */
    #[Override]
    public function recordActions(): RecordActionsData
    {
        return MetricActionsData::from($this);
    }

    /**
     * The keys of the names of the metrics of the project, or of those outside every project.
     *
     * @param  Option<string>  $projectId
     * @return list<string>
     */
    public static function takenNamesIn(Option $projectId = new None()): array
    {
        $metrics = $projectId
            ->map(static fn (string $id): ModelQuery => self::query()->forProject($id))
            ->getOrCall(static fn (): ModelQuery => self::query()->withoutProject());

        return $metrics->pluck('name_key')->values()->all();
    }

    /**
     * The numbers at any of the places of the drafts.
     *
     * @param  list<PointDraft>  $drafts
     * @return Collection<int, MetricPoint>
     */
    public function pointsAt(array $drafts): Collection
    {
        return $this->points()->atPlaces($drafts)->get();
    }

    /**
     * How many numbers the selection holds, what they come to, and a mark of their state, in one query.
     */
    public function summaryOf(MetricSelection $selection): MetricSummary
    {
        $row = $this->points()->selected($selection)->toBase()->selectRaw(
            'count(*) as matches, sum(value) as total, round(avg(value), 6) as mean, '
            .'coalesce(sum(version), 0) as versions, max(updated_at) as changed',
        )->first();

        return new MetricSummary(
            (int) $row->matches,
            "{$row->matches} {$row->versions} {$row->changed}",
            Option::fromValue($row->total),
            Option::fromValue($row->mean),
        );
    }

    /**
     * The numbers of the selection, the latest first, from just past the one given.
     *
     * @param  MetricSelection  $selection
     * @param  int  $limit
     * @param  Option<array{string, string}>  $after  the moment and id of the last number of the page before
     * @return Collection<int, MetricPoint>
     */
    public function latestOf(MetricSelection $selection, int $limit, Option $after = new None()): Collection
    {
        $points = $this->points()->selected($selection)->latestFirst()->limit($limit);

        foreach ($after as [$at, $id]) {
            $points->whereRowValues(['at', 'id'], '<', [$at, $id]);
        }

        return $points->get();
    }

    /**
     * What the points read before, the latest correction first.
     *
     * @param  list<string>  $pointIds
     * @param  int  $limit
     * @return Collection<int, MetricPointChange>
     */
    public function changesOf(array $pointIds, int $limit): Collection
    {
        return $this->corrections()->forPoints($pointIds)->latest('created_at')->latest('id')->limit($limit)->get();
    }

    /**
     * Whether a number of the selection has the label.
     */
    public function hasLabel(MetricSelection $selection, string $name): bool
    {
        return $this->points()->selected($selection)->havingLabel($name)->exists();
    }

    /**
     * The first moment from which every number is still there; none while none was pruned.
     *
     * @return Option<CarbonImmutable>
     */
    public function completeFrom(): Option
    {
        return Option::ensure($this->pruned_through)
            ->map(static fn (string $through): CarbonImmutable => CarbonImmutable::parse($through)->addMillisecond());
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): MetricResource
    {
        return MetricResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Puts the metrics in the order of their names.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function byName(Builder $query): void
    {
        $query->orderByRaw('lower(name)')->orderBy('id');
    }

    /**
     * Loads each metric's latest number and project name together.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withListValues(Builder $query): void
    {
        $projects = Container::getInstance()->make(MetricProjectNames::class);

        $query->with('latestPoint')->afterQuery($projects->load(...));
    }

    /**
     * Keeps the metrics of the project.
     *
     * @param  Builder<self>  $query
     * @param  string  $projectId
     */
    #[Scope]
    protected function forProject(Builder $query, string $projectId): void
    {
        $query->where('project_id', $projectId);
    }

    /**
     * Keeps the metrics outside every project.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function withoutProject(Builder $query): void
    {
        $query->whereNull('project_id');
    }

    /**
     * Keeps the metric with the key.
     *
     * @param  Builder<self>  $query
     * @param  string  $key
     */
    #[Scope]
    protected function named(Builder $query, string $key): void
    {
        $query->where('name_key', $key);
    }

    /**
     * Keeps the metrics with nearly the same name, the first made first.
     *
     * @param  Builder<self>  $query
     * @param  string  $closeKey
     */
    #[Scope]
    protected function closeTo(Builder $query, string $closeKey): void
    {
        $query->where('close_key', $closeKey)->orderBy('id');
    }

    /**
     * Keeps the metrics with any of the keys.
     *
     * @param  Builder<self>  $query
     * @param  list<string>  $keys
     */
    #[Scope]
    protected function withNameKeys(Builder $query, array $keys): void
    {
        $query->whereIn('name_key', $keys);
    }

    /**
     * Keeps the metrics whose name holds the words, or is nearly them, by name.
     *
     * @param  Builder<self>  $query
     * @param  string  $words
     * @param  string  $closeKey
     */
    #[Scope]
    protected function matching(Builder $query, string $words, string $closeKey): void
    {
        $literal = addcslashes($words, '%_\\');

        $query->where(static function (Builder $names) use ($literal, $closeKey): void {
            $names->whereLike('name', "%{$literal}%")->orWhere('close_key', $closeKey);
        })->orderBy('name')->orderBy('id');
    }
}
