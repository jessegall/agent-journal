<?php

declare(strict_types=1);

namespace App\Engine\Health\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\JournalResource;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\Option;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * How one measure of the journal stood in five minutes, as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class HealthPointResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  HealthMeasure  $measure
     * @param  Carbon  $startsAt
     * @param  float  $value
     * @param  float  $peak
     * @param  float  $limit
     * @param  Option<string>  $total
     * @param  Option<string>  $journalShare
     * @param  list<array<string, mixed>>  $causes
     * @param  Option<string>  $nearSince
     * @param  Carbon  $measuredAt
     */
    public function __construct(
        public readonly string $id,
        public readonly HealthMeasure $measure,
        public readonly Carbon $startsAt,
        public readonly float $value,
        public readonly float $peak,
        public readonly float $limit,
        public readonly Option $total,
        public readonly Option $journalShare,
        public readonly array $causes,
        public readonly Option $nearSince,
        public readonly Carbon $measuredAt,
    ) {}
}
