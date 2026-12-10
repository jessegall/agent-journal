<?php

declare(strict_types=1);

namespace Domain\Memory\Resources;

use Domain\Memory\Enums\MemoryStatus;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;
use Spatie\LaravelData\Resource;

/**
 * A memory as it is sent out.
 */
#[MapInputName(SnakeCaseMapper::class)]
final class MemoryResource extends Resource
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
