<?php

declare(strict_types=1);

namespace Domain\Memory\Dtos;

use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Dto;

/**
 * One memory as its owner's list shows it.
 */
final class MemoryCard extends Dto
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        public readonly string $text,
        public readonly int $weight,
        public readonly int $revision,
    ) {}
}
