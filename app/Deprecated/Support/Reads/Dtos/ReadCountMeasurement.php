<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Reads\Dtos;

use Spatie\LaravelData\Dto;
use App\Deprecated\Support\Reads\Dtos\ReadCount;

/**
 * One measured operation: its label, what it read, and the value the work returned.
 *
 * @template TValue
 *
 * @deprecated
 */
final class ReadCountMeasurement extends Dto
{
    /**
     * @param  TValue  $measuredOutput
     */
    public function __construct(
        public readonly string $label,
        public readonly ReadCount $counts,
        public readonly mixed $measuredOutput,
    ) {}
}
