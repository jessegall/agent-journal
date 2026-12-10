<?php

declare(strict_types=1);

namespace Domain\Memory\Resources;

use Domain\Memory\Enums\MemoryStatus;
use Spatie\LaravelData\Data;

/**
 * A memory as it is sent out.
 */
final class MemoryResource extends Data
{
    public function __construct(
        public readonly string $id,
        public readonly string $actorId,
        public readonly int $number,
        public readonly string $text,
        public readonly int $weight,
        public readonly MemoryStatus $status,
    ) {}
}
