<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Dto\MeasureState;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Options\Option;
use App\Http\Health\HealthActionAddress;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One alert on the journal's health, or a measure near its limit, as the bar above every page and its list show it.
 */
#[TypeScript]
final class HealthAlertItemData extends JournalData
{
    /**
     * @param  HealthMeasure  $measure
     * @param  string  $title  what went wrong, or what is measured while it is only near its limit
     * @param  string  $value
     * @param  string  $valueOfTotal
     * @param  Option<string>  $cause
     * @param  Option<string>  $since  an ISO 8601 time
     * @param  string  $href  where the alert opens
     * @param  Option<string>  $ignoreHref  where an hour of quiet is asked for
     */
    public function __construct(
        public readonly HealthMeasure $measure,
        public readonly string $title,
        public readonly string $value,
        public readonly string $valueOfTotal,
        public readonly Option $cause,
        public readonly Option $since,
        public readonly string $href,
        public readonly Option $ignoreHref,
    ) {}

    /**
     * The measure as it stands now.
     */
    public static function fromMeasureState(MeasureState $state): self
    {
        $measure = $state->measure();
        $value = $measure->unit()->write($state->point->value);
        $valueOfTotal = $state->point->total->map(self::valueOf(?, $state))->getOrElse($value);
        $title = self::titleOf($state);
        $cause = $state->cause()->map(self::causeOf(?, $measure));
        $ignoreHref = $state->alert->map(HealthActionAddress::ignore(...));

        return new self(
            measure: $measure,
            title: $title,
            value: $value,
            valueOfTotal: $valueOfTotal,
            cause: $cause,
            since: $state->since(),
            href: route('settings.health.show', $measure, absolute: false),
            ignoreHref: $ignoreHref,
        );
    }

    /**
     * The name of the cause; for the memory also how much it takes, as several share it.
     */
    private static function causeOf(HealthCauseData $cause, HealthMeasure $measure): string
    {
        if ($measure->is(HealthMeasure::Memory)) {
            return "{$cause->name} {$cause->value}";
        }

        return $cause->name;
    }

    /**
     * What went wrong; what is measured while it is only near its limit.
     */
    private static function titleOf(MeasureState $state): string
    {
        if ($state->state->is(HealthStatus::Over)) {
            return $state->measure()->alertTitle();
        }

        return $state->measure()->label();
    }

    /**
     * The value of the measure against the total.
     */
    private static function valueOf(string|float $total, MeasureState $state): string
    {
        return $state->unit()->writeOf($state->point->value, (float) $total);
    }
}
