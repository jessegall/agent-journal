<?php

declare(strict_types=1);

namespace Domain\Metrics\Resources;

use App\Engine\Attributes\Generated;
use App\Engine\Data\Attributes\RelatedResourceOf;
use App\Engine\Data\JournalResource;
use App\Engine\Options\Option;
use Domain\Metrics\Models\MetricPoint;
use Domain\Metrics\Models\MetricPointChange;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * A metric as it is sent out.
 */
#[Generated('resource-shapes')]
#[MapInputName(SnakeCaseMapper::class)]
final class MetricResource extends JournalResource
{
    /**
     * @param  string  $id
     * @param  string  $actorId
     * @param  Option<string>  $projectId
     * @param  string  $name
     * @param  string  $nameKey
     * @param  string  $closeKey
     * @param  Option<string>  $unit
     * @param  Option<string>  $prunedThrough
     * @param  Carbon  $createdAt
     * @param  Carbon  $updatedAt
     * @param  Collection<int, MetricPointChangeResource>  $corrections
     * @param  Option<MetricPointResource>  $latestPoint
     * @param  Collection<int, MetricPointResource>  $points
     */
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly Option $projectId,
        public readonly string $name,
        public readonly string $nameKey,
        public readonly string $closeKey,
        public readonly Option $unit,
        public readonly Option $prunedThrough,
        public readonly Carbon $createdAt,
        public readonly Carbon $updatedAt,
        #[RelatedResourceOf(MetricPointChange::class)]
        #[DataCollectionOf(MetricPointChangeResource::class)]
        public readonly Collection $corrections,
        #[RelatedResourceOf(MetricPoint::class)]
        public readonly Option $latestPoint,
        #[RelatedResourceOf(MetricPoint::class)]
        #[DataCollectionOf(MetricPointResource::class)]
        public readonly Collection $points,
    ) {}
}
