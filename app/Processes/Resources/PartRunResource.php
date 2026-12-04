<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use App\Processes\Enums\CaptureStatus;
use App\Processes\Enums\LifecycleStatus;
use App\Processes\Enums\PartEndType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A part run as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class PartRunResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $processRunId,
        public readonly int $syntaxNode,
        public readonly int $attempt,
        public readonly string $operation,
        public readonly LifecycleStatus $lifecycle,
        public readonly CarbonImmutable|null $startedAt,
        public readonly CarbonImmutable|null $endedAt,
        public readonly int|null $pid,
        public readonly string|null $host,
        public readonly PartEndType $endType,
        public readonly int $endCode,
        public readonly string|null $endReason,
        public readonly bool $streamsDrained,
        public readonly string $skipReason,
        public readonly string $stopReason,
        public readonly CaptureStatus $captureState,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
