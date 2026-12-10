<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;

/**
 * What a new memory is made with.
 */
final class CreateMemoryData extends Data
{
    public function __construct(
        #[Max(400)]
        public readonly string $text,
        public readonly int $weight,
    ) {}
}
