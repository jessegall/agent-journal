<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Health section of the settings: every measure of the journal by its state, and the alerts that are over.
 */
#[TypeScript]
final class HealthData extends JournalData
{
    /**
     * @param  Option<string>  $measuredAt  an ISO 8601 time; none before the first measuring
     * @param  bool  $isWell  whether no measure is over or near its limit
     * @param  list<HealthMeasureGroupData>  $groups
     * @param  list<SolvedAlertData>  $solved  the newest first
     */
    public function __construct(
        public readonly Option $measuredAt,
        public readonly bool $isWell,
        #[DataCollectionOf(HealthMeasureGroupData::class)]
        public readonly array $groups,
        #[DataCollectionOf(SolvedAlertData::class)]
        public readonly array $solved,
    ) {}
}
