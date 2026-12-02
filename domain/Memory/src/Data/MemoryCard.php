<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use Spatie\LaravelData\Dto;

/**
 * One memory as its owner's list shows it.
 */
final class MemoryCard extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly int $number,
        public readonly string $text,
        public readonly int $weight,
        public readonly int $revision,
    ) {}
}
