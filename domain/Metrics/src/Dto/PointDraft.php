<?php

declare(strict_types=1);

namespace Domain\Metrics\Dto;

use App\Engine\Data\JournalDto;
use Carbon\CarbonImmutable;
use Domain\Metrics\Support\MetricMoment;

/**
 * A number to save: its value, its moment in the offset it was given with, and its labels.
 */
final class PointDraft extends JournalDto
{
    public function __construct(
        public readonly string $value,
        public readonly CarbonImmutable $at,
        public readonly bool $isEntryTime,
        public readonly MetricLabels $labels,
    ) {}

    /**
     * The moment as it is stored.
     */
    public function storedAt(): string
    {
        return $this->at->utc()->format(MetricMoment::STORED);
    }

    /**
     * What says which place the number stands at: its moment and its labels.
     */
    public function place(): string
    {
        return "{$this->storedAt()} {$this->labels->key()}";
    }
}
