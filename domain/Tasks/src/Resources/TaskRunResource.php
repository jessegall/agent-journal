<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskRunStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskRunResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        public readonly int $runNumber,
        public readonly string $startedByType,
        #[Ulid]
        public readonly string $startedById,
        public readonly TaskRunStatus $status,
        public readonly string|null $outcome = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
