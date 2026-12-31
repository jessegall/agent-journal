<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Health\Enums\HealthStatus;
use App\Engine\Health\Enums\HealthUnit;
use App\Engine\Health\Models\HealthAlert;
use App\Engine\Health\Models\HealthPoint;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use Carbon\CarbonImmutable;

/**
 * One measure as it stands now: its newest point, its state, and what else belongs to the same alert.
 */
final class MeasureState extends JournalDto
{
    /**
     * @param  HealthPoint  $point
     * @param  HealthStatus  $state
     * @param  Option<HealthAlert>  $alert  its own alert, also while another one leads
     * @param  Option<HealthMeasure>  $lead  the measure whose alert this one is part of; none for one that stands alone
     * @param  list<HealthCauseData>  $causes
     */
    public function __construct(
        public readonly HealthPoint $point,
        public readonly HealthStatus $state,
        public readonly Option $alert,
        public readonly Option $lead,
        public readonly array $causes,
    ) {}

    /**
     * What is measured.
     */
    public function measure(): HealthMeasure
    {
        return $this->point->measure;
    }

    /**
     * The unit the measure is written in.
     */
    public function unit(): HealthUnit
    {
        return $this->measure()->unit();
    }

    /**
     * Whether the measure is part of the alert of the lead.
     */
    public function isLedBy(HealthMeasure $lead): bool
    {
        return $this->lead->select($lead)->isDefined();
    }

    /**
     * Those of the states that are part of the alert of this one.
     *
     * @param  list<self>  $states
     * @return list<self>
     */
    public function ledAmong(array $states): array
    {
        $led = array_filter($states, fn (self $state): bool => $state->isLedBy($this->measure()));

        return array_values($led);
    }

    /**
     * Whether the measure stands alone in the state, and not as part of the alert of another.
     */
    public function leadsAs(HealthStatus $state): bool
    {
        return $this->lead->isEmpty() && $this->state->is($state);
    }

    /**
     * The alert the measure leads; none while it is part of that of another.
     *
     * @return Option<HealthAlert>
     */
    public function leadingAlert(): Option
    {
        if ($this->lead->isDefined()) {
            return new None();
        }

        return $this->alert;
    }

    /**
     * Since when it is over or near its limit, as an ISO 8601 time; none for one that is fine.
     *
     * @return Option<string>
     */
    public function since(): Option
    {
        foreach ($this->alert as $alert) {
            return new Some($alert->started_at->toIso8601String());
        }

        if ($this->state->isOneOf(HealthStatus::Near, HealthStatus::Over)) {
            return $this->point->near_since->map(
                static fn (string $since): string => CarbonImmutable::parse($since)->toIso8601String(),
            );
        }

        return new None();
    }

    /**
     * What is most likely the cause; none when nothing is known of it.
     *
     * @return Option<HealthCauseData>
     */
    public function cause(): Option
    {
        return Option::fromValue(array_first($this->causes));
    }
}
