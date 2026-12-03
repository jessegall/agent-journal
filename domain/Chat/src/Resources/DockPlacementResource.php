<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A dock placement as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class DockPlacementResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $dockableType,
        #[Ulid]
        public readonly string $dockableId,
        public readonly string $presentation,
        public readonly string $assignedByType,
        #[Ulid]
        public readonly string $assignedById,
        public readonly CarbonImmutable $assignedAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
