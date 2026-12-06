<?php

declare(strict_types=1);

namespace App\Support\Reads\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One measured operation: its label, what it read, and the value the work returned.
 *
 * @template TValue
 */
final class ReadCountMeasurement extends Dto
{
    /**
     * @param  TValue  $measuredOutput
     */
    public function __construct(
        public readonly string $label,
        public readonly ReadCounts $counts,
        public readonly mixed $measuredOutput,
    ) {}
}
