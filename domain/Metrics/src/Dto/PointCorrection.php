<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * What a number should read instead, written against the version the writer saw. What is left out stays.
 */
final class PointCorrection extends JournalDto
{
    /**
     * @param  string  $pointId
     * @param  int  $version
     * @param  string  $value
     * @param  Option<CarbonImmutable>  $at
     * @param  Option<MetricLabels>  $labels
     */
    public function __construct(
        public readonly string $pointId,
        public readonly int $version,
        public readonly string $value,
        public readonly Option $at = new None(),
        public readonly Option $labels = new None(),
    ) {}
}
