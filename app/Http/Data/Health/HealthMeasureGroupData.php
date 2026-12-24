<?php

declare(strict_types=1);

namespace App\Http\Data\Health;

use App\Engine\Data\JournalData;
use App\Engine\Health\Enums\HealthStatus;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The measures in one state, each with what is part of its alert below it.
 */
#[TypeScript]
final class HealthMeasureGroupData extends JournalData
{
    /**
     * @param  HealthStatus  $state
     * @param  string  $label
     * @param  int  $count  how many stand alone
     * @param  list<HealthMeasureData>  $measures
     */
    public function __construct(
        public readonly HealthStatus $state,
        public readonly string $label,
        public readonly int $count,
        #[DataCollectionOf(HealthMeasureData::class)]
        public readonly array $measures,
    ) {}
}
