<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task log entry as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskLogEntryResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        #[Ulid]
        public readonly string $taskRunId,
        public readonly int $runNumber,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $text,
        public readonly int $sequence,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
