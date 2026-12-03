<?php

declare(strict_types=1);

namespace App\Processes\Dtos;

use Spatie\LaravelData\Dto;

/**
 * Which reading of a part a live update carries: the reader revision and assessment it shows, and how far the reader
 * consumed each stream, so a client applies a newer reading and never mixes two.
 */
final class PartProjection extends Dto
{
    /**
     * @param  array<string, int>  $offsets
     */
    public function __construct(
        public readonly string $partRunId,
        public readonly string $readerRevisionId,
        public readonly string $resultId,
        public readonly array $offsets,
    ) {}
}
