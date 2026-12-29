<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\Attributes\Buildable;
use App\Engine\Data\JournalData;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Options\Option;
use App\Http\Data\Health\Builders\HealthMeasurePanelDataBuilder;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One measure of the journal's health in the panel: how it went, what it comes from and what it slows down.
 */
#[Buildable]
#[TypeScript]
final class HealthMeasurePanelData extends JournalData
{
    use HealthMeasurePanelDataBuilder;

    /**
     * @param  HealthMeasureData  $measure
     * @param  string  $valueOfTotal
     * @param  float  $top  the highest value the chart has room for
     * @param  list<string>  $pointValues  the written value of each point
     * @param  list<float|null>  $sharePoints  the part of the journal itself for each five minutes
     * @param  list<HealthCauseData>  $causes  the likeliest first
     * @param  Option<HealthRelatedData>  $lead  the alert this one is part of
     * @param  list<HealthRelatedData>  $slowed  what is slower because of it
     * @param  Option<string>  $ignoreHref
     * @param  Option<string>  $resumeHref
     * @param  Option<DockerRestartData>  $restart  offered while Docker waits for other programs
     */
    public function __construct(
        public readonly HealthMeasureData $measure,
        public readonly string $valueOfTotal,
        public readonly float $top,
        public readonly array $pointValues,
        public readonly array $sharePoints,
        #[DataCollectionOf(HealthCauseData::class)]
        public readonly array $causes,
        public readonly Option $lead,
        #[DataCollectionOf(HealthRelatedData::class)]
        public readonly array $slowed,
        public readonly Option $ignoreHref,
        public readonly Option $resumeHref,
        public readonly Option $restart,
    ) {}
}
