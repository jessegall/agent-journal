<?php

declare(strict_types=1);

namespace Domain\Memory\Data;

use Domain\Memory\Enums\MemoryStatus;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

/**
 * What changes on a memory: each part left out stays as it is.
 */
final class UpdateMemoryData extends Data
{
    public function __construct(
        #[Max(400)]
        public readonly string|Optional $text = new Optional(),
        public readonly int|Optional $weight = new Optional(),
        public readonly MemoryStatus|Optional $status = new Optional(),
    ) {}
}
