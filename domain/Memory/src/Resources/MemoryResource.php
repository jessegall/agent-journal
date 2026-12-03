<?php

declare(strict_types=1);

namespace Domain\Memory\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A memory as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class MemoryResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $numberGroupId,
        public readonly int $number,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $text,
        public readonly int $weight,
        public readonly int $revision,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
