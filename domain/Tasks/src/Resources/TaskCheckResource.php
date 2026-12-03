<?php

declare(strict_types=1);

namespace Domain\Tasks\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A task check as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class TaskCheckResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $taskId,
        #[Ulid]
        public readonly string $taskRunId,
        public readonly int $runNumber,
        public readonly string $operation,
        public readonly string $callerType,
        #[Ulid]
        public readonly string $callerId,
        #[Ulid]
        public readonly string $processRunId,
        #[Ulid]
        public readonly string|null $resultReceiptId,
        public readonly string|null $outcome,
        public readonly CarbonImmutable $createdAt,
        public readonly CarbonImmutable|null $boundAt,
    ) {}
}
