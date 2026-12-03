<?php

declare(strict_types=1);

namespace Domain\Documents\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A record settlement as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class RecordSettlementResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $parentType,
        #[Ulid]
        public readonly string $parentId,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $reason,
        public readonly int|null $revisionNumber,
        public readonly CarbonImmutable $settledAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
