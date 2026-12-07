<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task wait as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskDependencyResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $createdByType,
        #[Ulid]
        public readonly string $createdById,
        public readonly CarbonImmutable|null $skippedAt,
        public readonly string|null $skippedByType,
        #[Ulid]
        public readonly string|null $skippedById,
        public readonly string|null $skipReason,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
