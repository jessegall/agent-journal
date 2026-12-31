<?php

declare(strict_types=1);

namespace App\Engine\Health\Models;

use App\Engine\Domains\RootModel;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Events\HealthAlertIgnored;
use App\Engine\Health\Events\HealthAlertReturned;
use App\Engine\Health\Events\HealthAlertShown;
use App\Engine\Health\Events\HealthAlertSolved;
use App\Engine\Health\Events\HealthEvent;
use App\Engine\Health\Resources\HealthAlertResource;
use App\Engine\Options\ClearableOption;
use App\Engine\Records\Attributes\ReloadSignal;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Override;

/**
 * A measure that went over its limit, from its first moment until it was under it again. It shows only once it stayed
 * over it for a while, so one slow moment alerts nobody.
 *
 * @property string $id
 * @property HealthMeasure $measure
 * @property Carbon $started_at
 * @property ClearableOption<string> $shown_at
 * @property ClearableOption<string> $ended_at
 * @property ClearableOption<string> $ignored_until
 *
 * @method static \App\Engine\Domains\ModelQuery<static> endedBefore(\Carbon\CarbonImmutable $time)
 * @method static \App\Engine\Domains\ModelQuery<static> forMeasure(\App\Engine\Health\Enums\HealthMeasure $measure)
 * @method static \App\Engine\Domains\ModelQuery<static> newModelQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newQuery()
 * @method static \App\Engine\Domains\ModelQuery<static> newestFirst()
 * @method static \App\Engine\Domains\ModelQuery<static> open()
 * @method static \App\Engine\Domains\ModelQuery<static> query()
 * @method static \App\Engine\Domains\ModelQuery<static> showing()
 * @method static \App\Engine\Domains\ModelQuery<static> solved()
 * @method static \App\Engine\Domains\ModelQuery<static> solvedSince(\Carbon\CarbonImmutable $time)
 *
 * @mixin \Eloquent
 */
#[Table('health_alerts')]
#[ReloadSignal(HealthEvent::class)]
final class HealthAlert extends RootModel
{
    /**
     * The setting that shows an alert in a bar above every page.
     */
    public const string SHOWN_ABOVE_PAGES = 'engine.health_bar';

    /**
     * The seconds a measure is over its limit before its alert shows.
     */
    public const int SHOWN_AFTER_SECONDS = 20;

    /**
     * The seconds after its end in which an alert returns as the same one.
     */
    private const int RETURNS_WITHIN_SECONDS = 60;

    /**
     * The days a solved alert is kept.
     */
    private const int DAYS_KEPT = 7;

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
     */
    #[Override]
    protected function casts(): array
    {
        return [
            'measure' => HealthMeasure::class,
            'started_at' => 'datetime',
            'shown_at' => ClearableOption::class,
            'ended_at' => ClearableOption::class,
            'ignored_until' => ClearableOption::class,
        ];
    }

    // ----------[ Constructors ]----------

    /**
     * The alert of a measure that went over its limit: the one that ended a moment ago, which returns, or a new one. A new
     * one stays quiet for as long as the one before it was to be.
     */
    public static function openFor(HealthMeasure $measure): self
    {
        $since = CarbonImmutable::now()->subSeconds(self::RETURNS_WITHIN_SECONDS);
        $ended = self::query()->forMeasure($measure)->solvedSince($since)->newestFirst()->limit(1)->option();

        foreach ($ended as $alert) {
            $alert->ended_at->clear();

            $alert->save();

            $alert->raise(new HealthAlertReturned($alert->id));

            return $alert;
        }

        $alert = new self();

        $alert->measure = $measure;
        $alert->started_at = now();

        foreach (self::query()->forMeasure($measure)->newestFirst()->limit(1)->option() as $previous) {
            if ($previous->isIgnored()) {
                $alert->ignored_until = $previous->ignored_until->get();
            }
        }

        $alert->save();

        return $alert;
    }

    // ----------[ Mutations ]----------

    /**
     * Shows the alert once it is over its limit for long enough.
     */
    public function showWhenDue(): void
    {
        $isDue = $this->started_at->lte(now()->subSeconds(self::SHOWN_AFTER_SECONDS));

        if ($this->shown_at->isDefined() || ! $isDue) {
            return;
        }

        $this->shown_at = now();

        $this->save();

        $this->raise(new HealthAlertShown($this->id));
    }

    /**
     * Ends the alert; one that never showed leaves nothing.
     */
    public function end(): void
    {
        if ($this->shown_at->isEmpty()) {
            $this->delete();

            return;
        }

        $this->ended_at = now();

        $this->save();

        $this->raise(new HealthAlertSolved($this->id));
    }

    /**
     * Keeps the alert quiet until the time.
     */
    public function ignoreUntil(CarbonImmutable $time): void
    {
        $this->ignored_until = $time->toIso8601String();

        $this->save();

        $this->raise(new HealthAlertIgnored($this->id));
    }

    /**
     * Shows an alert that was kept quiet again.
     */
    public function resume(): void
    {
        $this->ignored_until->clear();

        $this->save();

        $this->raise(new HealthAlertReturned($this->id));
    }

    /**
     * Deletes the alerts that were solved longer ago than they are kept.
     */
    public static function deleteOld(): void
    {
        self::query()->endedBefore(CarbonImmutable::now()->subDays(self::DAYS_KEPT))->delete();
    }

    // ----------[ Predicates ]----------

    /**
     * Whether the alert is kept quiet now.
     */
    public function isIgnored(): bool
    {
        return $this->ignored_until
            ->filter(static fn (string $until): bool => CarbonImmutable::parse($until)->isFuture())
            ->isDefined();
    }

    // ----------[ Getters ]----------

    /**
     * Whether an alert of the measure stands open.
     */
    public static function isOpen(HealthMeasure $measure): bool
    {
        return self::query()->forMeasure($measure)->open()->exists();
    }

    /**
     * The alerts that stand open, by the name of their measure.
     *
     * @return array<string, self>
     */
    public static function openByMeasure(): array
    {
        return self::query()->open()->get()->keyBy(static fn (self $alert): string => $alert->measure->value)->all();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function asResource(): HealthAlertResource
    {
        return HealthAlertResource::from($this);
    }

    // ----------[ Scopes ]----------

    /**
     * Limits the query to the alerts of one measure.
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
     * Limits the query to the measures that are over their limit now.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('ended_at');
    }

    /**
     * Limits the query to the alerts the user sees now, also those kept quiet.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function showing(Builder $query): void
    {
        $query->scopes(['open'])->whereNotNull('shown_at');
    }

    /**
     * Limits the query to the alerts that are over.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function solved(Builder $query): void
    {
        $query->whereNotNull('ended_at');
    }

    /**
     * Limits the query to the alerts that ended at or after the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $time
     */
    #[Scope]
    protected function solvedSince(Builder $query, CarbonImmutable $time): void
    {
        $query->where('ended_at', '>=', $time);
    }

    /**
     * Limits the query to the alerts that ended before the time.
     *
     * @param  Builder<self>  $query
     * @param  CarbonImmutable  $time
     */
    #[Scope]
    protected function endedBefore(Builder $query, CarbonImmutable $time): void
    {
        $query->where('ended_at', '<', $time);
    }

    /**
     * Gives the alert that ended last first.
     *
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function newestFirst(Builder $query): void
    {
        $query->latest('ended_at');
    }
}
