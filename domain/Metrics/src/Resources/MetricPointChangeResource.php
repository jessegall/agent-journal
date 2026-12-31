<?php

declare(strict_types=1);

namespace Domain\Metrics\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Metrics\Models\Metric;
use Illuminate\Support\Carbon;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A change of a point as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class MetricPointChangeResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $metricId
     * @param  string  $pointId
     * @param  string  $actorId
     * @param  string  $value
     * @param  Carbon  $at
     * @param  int  $offsetMinutes
     * @param  array<string, int|string>  $labels
     * @param  int  $version
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Option<MetricResource>  $root
     */
    public function __construct(
        public readonly string $id,
        public readonly string $metricId,
        public readonly string $pointId,
        public readonly string $actorId,
        public readonly string $value,
        public readonly Carbon $at,
        public readonly int $offsetMinutes,
        public readonly array $labels,
        public readonly int $version,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(Metric::class)]
        public readonly Option $root,
    ) {}
}
