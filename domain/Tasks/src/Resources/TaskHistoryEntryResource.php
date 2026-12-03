<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Carbon\CarbonImmutable;
use Domain\Tasks\Enums\TaskStatus;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task history entry as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskHistoryEntryResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        #[Ulid]
        public readonly string|null $taskRunId,
        public readonly int|null $runNumber,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly TaskStatus $fromState,
        public readonly TaskStatus $toState,
        public readonly string|null $text,
        public readonly int $sequence,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
