<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What saving numbers came to.
 */
final class StoredMetric extends JournalDto
{
    /**
     * @param  string  $metricId
     * @param  string  $name
     * @param  list<StoredPoint>  $points  in the order they were sent
     * @param  Option<string>  $unit
     */
    public function __construct(
        public readonly string $metricId,
        public readonly string $name,
        public readonly array $points,
        public readonly Option $unit = new None(),
    ) {}
}
