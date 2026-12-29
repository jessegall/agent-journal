<?php

declare(strict_types=1);

namespace App\Engine\Health;

use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Models\HealthPoint;
use App\Engine\Health\Support\MissedRoundReader;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Container\Attributes\Scoped;

/**
 * Reads how every measure of the journal stands now. A slower page is no alert of its own while the memory is full: it
 * is part of that one, so one cause makes one alert.
 */
#[Scoped]
final readonly class HealthStateReader
{
    public function __construct(private MissedRoundReader $rounds) {}

    /**
     * The state of each measure that is read now, the heaviest measure first; only that of the rounds once they stopped.
     *
     * @return list<MeasureState>
     */
    public function read(): array
    {
        $recent = self::recentPoints();
        $stopped = $this->rounds->read($recent);

        if ($stopped->isDefined()) {
            return [$stopped->get()];
        }

        return self::statesOf(self::currentAmong($recent));
    }

    /**
     * How each of the points stands, with the alert that shows for it.
     *
     * @param  Collection<string, HealthPoint>  $points
     * @return list<MeasureState>
     */
    private static function statesOf(Collection $points): array
    {
        $alerts = HealthAlert::query()->showing()->get()->toBase()
            ->keyBy(static fn (HealthAlert $alert): string => $alert->measure->value);

        $states = [];

        foreach (HealthMeasure::cases() as $measure) {
            foreach (Option::fromValue($points->get($measure->value)) as $point) {
                $states[] = self::stateOf($point, $alerts, $points);
            }
        }

        return $states;
    }

    /**
     * The points of the last rounds, the oldest first.
     *
     * @return Collection<int, HealthPoint>
     */
    private static function recentPoints(): Collection
    {
        $since = CarbonImmutable::now()->subMinutes(2 * HealthPoint::MINUTES);

        return HealthPoint::query()->startedSince($since)->inOrder()->get()->toBase();
    }

    /**
     * The newest point of each measure that is still read, by the measure.
     *
     * @param  Collection<int, HealthPoint>  $recent
     * @return Collection<string, HealthPoint>
     */
    private static function currentAmong(Collection $recent): Collection
    {
        return $recent
            ->filter(static fn (HealthPoint $point): bool => $point->isCurrent())
            ->keyBy(static fn (HealthPoint $point): string => $point->measure->value);
    }

    /**
     * How the measure of the point stands.
     *
     * @param  HealthPoint  $point
     * @param  Collection<string, HealthAlert>  $alerts
     * @param  Collection<string, HealthPoint>  $points
     * @return MeasureState
     */
    private static function stateOf(HealthPoint $point, Collection $alerts, Collection $points): MeasureState
    {
        $alert = Option::fromValue($alerts->get($point->measure->value));
        $lead = $alert->flatMap(static fn (HealthAlert $found): Option => self::leadOf($found->measure, $alerts));
        $leading = $lead->map(static fn (HealthMeasure $cause): HealthAlert => $alerts[$cause->value])->orElse($alert);

        $state = $leading->map(self::statusOf(...))->getOrElse($point->status());
        $causes = self::causesOf($point, $alerts, $points);

        return new MeasureState($point, $state, $alert, $lead, $causes);
    }

    /**
     * How a measure with the alert stands.
     */
    private static function statusOf(HealthAlert $alert): HealthStatus
    {
        if ($alert->isIgnored()) {
            return HealthStatus::Ignored;
        }

        return HealthStatus::Over;
    }

    /**
     * The measure whose alert the alert of this one is part of; none when it stands alone.
     *
     * @param  HealthMeasure  $measure
     * @param  Collection<string, HealthAlert>  $alerts
     * @return Option<HealthMeasure>
     */
    private static function leadOf(HealthMeasure $measure, Collection $alerts): Option
    {
        foreach ($measure->possibleCauses() as $cause) {
            if ($alerts->has($cause->value)) {
                return new Some($cause);
            }
        }

        return new None();
    }

    /**
     * What the measure comes from, the likeliest first: a second journal goes before everything it slows down.
     *
     * @param  HealthPoint  $point
     * @param  Collection<string, HealthAlert>  $alerts
     * @param  Collection<string, HealthPoint>  $points
     * @return list<HealthCauseData>
     */
    private static function causesOf(HealthPoint $point, Collection $alerts, Collection $points): array
    {
        $second = HealthMeasure::SecondJournal;
        $isSlowed = self::leadOf($second, $alerts)->select($point->measure)->isDefined();

        if (! $isSlowed || ! $alerts->has($second->value)) {
            return $point->causesFound();
        }

        $journals = Option::fromValue($points->get($second->value))
            ->map(static fn (HealthPoint $found): array => $found->causesFound())
            ->getOrElse([]);

        return [...$journals, ...$point->causesFound()];
    }
}
