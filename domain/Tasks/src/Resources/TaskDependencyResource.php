<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task wait as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class TaskDependencyResource extends Resource
{
    /**
     * @param  Collection<int, TaskDependencyHistoryResource>  $history
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $createdByType,
        #[Ulid]
        public readonly string $createdById,
        public readonly CarbonImmutable|null $skippedAt = null,
        public readonly string|null $skippedByType = null,
        #[Ulid]
        public readonly string|null $skippedById = null,
        public readonly string|null $skipReason = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[DataCollectionOf(TaskDependencyHistoryResource::class)]
        public readonly Collection $history = new Collection(),
    ) {}
}
