<?php

declare(strict_types=1);

namespace App\Engine\Health\Dto;

use App\Engine\Data\JournalDto;
use App\Engine\Health\Data\HealthCauseData;
use App\Engine\Health\Enums\HealthMeasure;
use App\Engine\Options\None;
use App\Engine\Options\Option;

/**
 * How one measure stands now: its value, the limit it may not go over, and what it comes from.
 */
final class HealthReading extends JournalDto
{
    /**
     * @param  HealthMeasure  $measure
     * @param  float  $value
     * @param  float  $limit
     * @param  list<HealthCauseData>  $causes  what takes most, the heaviest first
     * @param  Option<float>  $total  what there is of it, such as the memory of the machine
     * @param  Option<float>  $journalShare  the part the journal itself takes
     */
    public function __construct(
        public readonly HealthMeasure $measure,
        public readonly float $value,
        public readonly float $limit,
        public readonly array $causes = [],
        public readonly Option $total = new None(),
        public readonly Option $journalShare = new None(),
    ) {}

    /**
     * Whether the value is over its limit.
     */
    public function isOverLimit(): bool
    {
        return $this->value > $this->limit;
    }
}
