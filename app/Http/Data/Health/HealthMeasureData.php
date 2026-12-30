<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Models\HealthPoint;
use App\Engine\Options\Option;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One measure of the journal's health in the list: its value against its limit, how it went in the last hours, and since
 * when it is over or near that limit.
 */
#[TypeScript]
final class HealthMeasureData extends JournalData
{
    /**
     * @param  HealthMeasure  $measure
     * @param  string  $name
     * @param  HealthStatus  $state
     * @param  bool  $isLed  whether it is part of the alert of the measure above it
     * @param  string  $value
     * @param  string  $limit
     * @param  bool  $isNoneAllowed  whether the limit is that there is none
     * @param  Option<string>  $share  the part of the journal itself
     * @param  Option<string>  $since  an ISO 8601 time
     * @param  Option<string>  $ignoredUntil  an ISO 8601 time
     * @param  list<float|null>  $points  a value for each five minutes, the newest last; null where nothing was measured
     * @param  float  $limitPoint
     * @param  float  $nearPoint  from where it is near its limit
     * @param  string  $href
     * @param  bool  $isOpen  whether the panel shows it
     */
    public function __construct(
        public readonly HealthMeasure $measure,
        public readonly string $name,
        public readonly HealthStatus $state,
        public readonly bool $isLed,
        public readonly string $value,
        public readonly string $limit,
        public readonly bool $isNoneAllowed,
        public readonly Option $share,
        public readonly Option $since,
        public readonly Option $ignoredUntil,
        public readonly array $points,
        public readonly float $limitPoint,
        public readonly float $nearPoint,
        public readonly string $href,
        public readonly bool $isOpen,
    ) {}

    /**
     * The measure as it stands now.
     *
     * @param  MeasureState  $state
     * @param  list<float|null>  $points
     * @param  bool  $isOpen
     * @return self
     */
    public static function ofState(MeasureState $state, array $points, bool $isOpen): self
    {
        $measure = $state->measure();
        $unit = $measure->unit();
        $point = $state->point;
        $isNoneAllowed = (float) $point->limit === 0.0;
        $isNoneLeft = $isNoneAllowed && (float) $point->value === 0.0;
        $share = $point->journal_share->map(static fn (string|float $taken): string => $unit->write((float) $taken));

        $value = self::shownValue($isNoneLeft, $unit, $point);
        $limit = self::shownLimit($isNoneAllowed, $unit, $point);

        $ignored = $state->alert
            ->filter(static fn (HealthAlert $alert): bool => $alert->isIgnored())
            ->flatMap(static fn (HealthAlert $alert): Option => $alert->ignored_until);

        return new self(
            measure: $measure,
            name: $measure->label(),
            state: $state->state,
            isLed: $state->lead->isDefined(),
            value: $value,
            limit: $limit,
            isNoneAllowed: $isNoneAllowed,
            share: $share,
            since: $state->since(),
            ignoredUntil: $ignored,
            points: $points,
            limitPoint: $point->limit,
            nearPoint: $point->nearFrom(),
            href: route('settings.health.show', $measure),
            isOpen: $isOpen,
        );
    }

    /**
     * The value as it is written, or that there is none.
     */
    private static function shownValue(bool $isNoneLeft, HealthUnit $unit, HealthPoint $point): string
    {
        if ($isNoneLeft) {
            return __('core.engine.health.none');
        }

        return $unit->write($point->value);
    }

    /**
     * The limit as it is written, or that none is allowed.
     */
    private static function shownLimit(bool $isNoneAllowed, HealthUnit $unit, HealthPoint $point): string
    {
        if ($isNoneAllowed) {
            return __('core.engine.health.none_allowed');
        }

        return $unit->write($point->limit);
    }
}
