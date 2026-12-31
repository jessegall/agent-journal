<?php

declare(strict_types=1);

namespace App\Engine\Health\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\HealthReading;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\Resources\HealthPointResource;
use App\Engine\Options\ClearableOption;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * How one measure stood in five minutes: its last value and its highest. The newest point of a measure is how it stands
 * now.
 *
 * @property string $id
 * @property HealthMeasure $measure
 * @property Carbon $starts_at
 * @property float $value
 * @property float $peak
 * @property float $limit
 * @property ClearableOption<string> $total
 * @property ClearableOption<string> $journal_share
 * @property list<array<string, mixed>> $causes
 * @property ClearableOption<string> $near_since
 * @property Carbon $measured_at
 *
 * @method static \App\Engine\Domains\ModelQuery<static> forMeasure(\App\Engine\Health\Enums\HealthMeasure $measure)
 * @method static \App\Engine\Domains\ModelQuery<static> inOrder()
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> startedBefore(\Carbon\CarbonImmutable $time)
 * @method static \App\Engine\Domains\ModelQuery<static> startedSince(\Carbon\CarbonImmutable $time)
 *
 * @mixin \Eloquent
 */
#[Table('health_points')]
final class HealthPoint extends RootModel
{
    /**
     * The minutes one point covers.
     */
    public const int MINUTES = 5;

    /**
     * The hours the points are kept.
     */
    public const int HOURS_KEPT = 6;

    /**
     * How many seconds without a new value make a measure one that is no longer read.
     */
    private const int SILENT_AFTER_SECONDS = 60;

    /**
     * The part of a limit from which a value is near it.
     */
    private const float NEAR_SHARE = 0.9;

    /**
     * {@inheritDoc}
     */
    public $timestamps = false;

    /**
     * A later version may have written a measure this one does not know, while both run during an update.
     */
    #[Override]
    protected static function booted(): void
    {
        self::addGlobalScope('known-measure', static function (Builder $query): void {
            $query->whereIn($query->qualifyColumn('measure'), HealthMeasure::cases());
        });
    }

    /**
     * {@inheritDoc}
     *
     * @column causes list<array<string, mixed>>
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'measure' => HealthMeasure::class,
            'starts_at' => 'datetime',
            'value' => 'float',
            'peak' => 'float',
            'limit' => 'float',
            'total' => ClearableOption::class,
            'journal_share' => ClearableOption::class,
            'causes' => 'array',
            'near_since' => ClearableOption::class,
            'measured_at' => 'datetime',
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The point of these five minutes with the reading in it: the newest one of its measure, or a new one after it. It
     * is not written yet.
     *
     * @param  HealthReading  $reading
     * @param  Option<self>  $newest
     * @return self
     */
    public static function of(HealthReading $reading, Option $newest = new None()): self
    {
        $startsAt = self::startOfNow();
        $near = $newest->flatMap(static fn (self $last): Option => $last->near_since);

        $point = $newest->filter(static fn (self $last): bool => $last->starts_at->equalTo($startsAt))
            ->getOrCall(static fn (): self => new self());

        $point->fillFromData($reading);

        $peakBefore = Option::fromValue($point->peak)->getOrElse($point->value);

        $point->id ??= $point->newUniqueId();
        $point->starts_at = Carbon::instance($startsAt);
        $point->peak = max($point->value, $peakBefore);
        $point->measured_at = now();
        $point->near_since = Option::when($point->isNearLimit(), $near->getOrElse(now()->toIso8601String()));

        return $point;
    }

    /**
     * The reading as it has stood since the time, which is shown and never kept.
     */
    public static function standingSince(HealthReading $reading, CarbonImmutable $since): self
    {
        $point = new self();

        $point->fillFromData($reading);

        $point->measured_at = Carbon::instance($since);
        $point->near_since = new Some($since->toIso8601String());

        return $point;
    }

    // ----------[ Mutations ]----------

    /**
     * Writes the points in one query, however many there are.
     *
     * @param  list<self>  $points
     */
    public static function keepAll(array $points): void
    {
        $rows = array_map(static fn (self $point): array => $point->getAttributes(), $points);
        $columns = array_fill_keys(array_keys(array_merge(...$rows)), null);

        self::query()->upsert(
            array_map(array_replace($columns, ?), $rows),
            ['measure', 'starts_at'],
        );
    }

    /**
     * Deletes the points that are older than they are kept.
     */
    public static function deleteOld(): void
    {
        self::query()->startedBefore(CarbonImmutable::now()->subHours(self::HOURS_KEPT))->delete();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the measure was taken in this minute.
     */
    public function isOfThisMinute(): bool
    {
        return $this->measured_at->greaterThanOrEqualTo(now()->startOfMinute());
    }

    /**
     * Whether the measure is still read; one that is not says nothing of now.
     */
    public function isCurrent(): bool
    {
        return $this->measured_at->isAfter(now()->subSeconds(self::SILENT_AFTER_SECONDS));
    }

    /**
     * Whether the value is close to its limit, and not over it.
     */
    public function isNearLimit(): bool
    {
        return $this->limit > 0 && $this->value > $this->nearFrom() && $this->value <= $this->limit;
    }

    // ----------[ Getters ]----------

    /**
     * The newest point of each measure that is still read, by the name of the measure.
     *
     * @return array<string, self>
     */
    public static function newestByMeasure(): array
    {
        return self::query()
            ->startedSince(self::startOfNow()->subMinutes(self::MINUTES))
            ->inOrder()
            ->get()
            ->keyBy(static fn (self $point): string => $point->measure->value)
            ->all();
    }

    /**
     * How the measure stands while it has no alert.
     */
    public function status(): HealthStatus
    {
        if ($this->isNearLimit()) {
            return HealthStatus::Near;
        }

        return HealthStatus::Fine;
    }

    /**
     * The value from which the measure is near its limit.
     */
    public function nearFrom(): float
    {
        return $this->limit * self::NEAR_SHARE;
    }

    /**
     * When the point of now started, on the clock's whole five minutes.
     */
    public static function startOfNow(): CarbonImmutable
    {
        return CarbonImmutable::now()->floorMinutes(self::MINUTES);
    }

    /**
     * What the measure comes from, the heaviest first.
     *
     * @return list<HealthCauseData>
     */
    public function causesFound(): array
    {
        return array_values(HealthCauseData::collect($this->causes));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): HealthPointResource
    {
        return HealthPointResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the points of one measure.
     *
     * @param  Builder<self>  $query
     * @param  HealthMeasure  $measure
     */
    #[Scope]
    protected function forMeasure(Builder $query, HealthMeasure $measure): void
    {
        $query->where('measure', $measure);
    }

    /**
     * Gives the point measured last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('starts_at');
    }

    /**
     * Gives the points in the order they were measured.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function inOrder(Builder $query): void
    {
        $query->oldest('starts_at');
    }

    /**
     * Limits the query to the points that started before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $time
     */
    #[Scope]
    protected function startedBefore(Builder $query, CarbonImmutable $time): void
    {
        $query->where('starts_at', '<', $time);
    }

    /**
     * Limits the query to the points that started at or after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $time
     */
    #[Scope]
    protected function startedSince(Builder $query, CarbonImmutable $time): void
    {
        $query->where('starts_at', '>=', $time);
    }
}
