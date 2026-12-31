<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * What a selection of numbers comes to.
 */
final class MetricSummary extends JournalDto
{
    /**
     * @param  int  $count
     * @param  string  $mark  changes whenever a number of the selection is added, corrected or deleted
     * @param  Option<string>  $sum  none for no numbers
     * @param  Option<string>  $mean  rounded to six decimals; none for no numbers
     */
    public function __construct(
        public readonly int $count,
        public readonly string $mark,
        public readonly Option $sum = new None(),
        public readonly Option $mean = new None(),
    ) {}
}
