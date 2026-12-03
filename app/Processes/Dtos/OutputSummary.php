<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Dto;

/**
 * A run's output summary: its mode and lifecycle and every part with its result.
 */
final class OutputSummary extends Dto
{
    /**
     * @param  list<PartSummary>  $parts
     */
    public function __construct(
        public readonly string $label,
        public readonly string $mode,
        public readonly string $lifecycle,
        #[DataCollectionOf(PartSummary::class)]
        public readonly array $parts,
    ) {}
}
