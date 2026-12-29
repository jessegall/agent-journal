<?php

declare(strict_types=1);

namespace App\Http\Data\Health\Builders;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Exceptions\BuildIncomplete;
use App\Engine\Data\ValueBuilding;
use App\Engine\Options\Option;
use App\Http\Data\Health\DockerRestartData;
use App\Http\Data\Health\HealthMeasureData;
use App\Http\Data\Health\HealthMeasurePanelData;
use App\Http\Data\Health\HealthRelatedData;

/**
 * Builds a HealthMeasurePanelData one value at a time; written by data-builder, do not edit by hand.
 */
#[Generated('data-builder')]
final class HealthMeasurePanelDataBuilding extends ValueBuilding
{
    /**
     * The values the class cannot be built without.
     */
    private const array REQUIRED = ['measure', 'valueOfTotal', 'top'];

    /**
     * The builder with the measure set.
     *
     * @param  HealthMeasureData  $measure
     * @return self
     */
    public function measure(HealthMeasureData $measure): self
    {
        return $this->with('measure', $measure);
    }

    /**
     * The builder with the value of total set.
     *
     * @param  string  $valueOfTotal
     * @return self
     */
    public function valueOfTotal(string $valueOfTotal): self
    {
        return $this->with('valueOfTotal', $valueOfTotal);
    }

    /**
     * The builder with the top set.
     *
     * @param  float  $top
     * @return self
     */
    public function top(float $top): self
    {
        return $this->with('top', $top);
    }

    /**
     * The builder with the point values set.
     *
     * @param  list<string>  $pointValues
     * @return self
     */
    public function pointValues(array $pointValues): self
    {
        return $this->with('pointValues', $pointValues);
    }

    /**
     * The builder with the share points set.
     *
     * @param  list<(float | null)>  $sharePoints
     * @return self
     */
    public function sharePoints(array $sharePoints): self
    {
        return $this->with('sharePoints', $sharePoints);
    }

    /**
     * The builder with the causes set.
     *
     * @param  array<mixed>  $causes
     * @return self
     */
    public function causes(array $causes): self
    {
        return $this->with('causes', $causes);
    }

    /**
     * The builder with the lead set.
     *
     * @param  Option<HealthRelatedData>|HealthRelatedData  $lead
     * @return self
     */
    public function lead(mixed $lead): self
    {
        return $this->with('lead', $lead);
    }

    /**
     * The builder with the slowed set.
     *
     * @param  array<mixed>  $slowed
     * @return self
     */
    public function slowed(array $slowed): self
    {
        return $this->with('slowed', $slowed);
    }

    /**
     * The builder with the ignore href set.
     *
     * @param  Option<string>|string  $ignoreHref
     * @return self
     */
    public function ignoreHref(mixed $ignoreHref): self
    {
        return $this->with('ignoreHref', $ignoreHref);
    }

    /**
     * The builder with the resume href set.
     *
     * @param  Option<string>|string  $resumeHref
     * @return self
     */
    public function resumeHref(mixed $resumeHref): self
    {
        return $this->with('resumeHref', $resumeHref);
    }

    /**
     * The builder with the restart set.
     *
     * @param  Option<DockerRestartData>|DockerRestartData  $restart
     * @return self
     */
    public function restart(mixed $restart): self
    {
        return $this->with('restart', $restart);
    }

    /**
     * The HealthMeasurePanelData of the values set; refused while a required value is missing.
     *
     * @return HealthMeasurePanelData
     *
     * @throws BuildIncomplete
     */
    public function build(): HealthMeasurePanelData
    {
        return $this->built(HealthMeasurePanelData::class, self::REQUIRED);
    }
}
