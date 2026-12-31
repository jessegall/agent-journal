<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Carbon\CarbonImmutable;

/**
 * Which numbers of a metric are asked for: those with every one of the labels, from a moment and before another.
 */
final class MetricSelection extends JournalDto
{
    /**
     * @param  MetricLabels  $labels
     * @param  Option<CarbonImmutable>  $from  the first moment that counts
     * @param  Option<CarbonImmutable>  $until  the first moment that no longer counts
     */
    public function __construct(
        public readonly MetricLabels $labels,
        public readonly Option $from = new None(),
        public readonly Option $until = new None(),
    ) {}
}
