<?php

declare(strict_types=1);

namespace App\Processes\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A process output as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProcessOutputResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $number,
        #[Ulid]
        public readonly string|null $projectId,
        #[Ulid]
        public readonly string $processRunId,
        public readonly string|null $actorType,
        #[Ulid]
        public readonly string|null $actorId,
        public readonly int|null $waitedSeconds,
        public readonly CarbonImmutable $movedAt,
        public readonly CarbonImmutable|null $movedOnAt = null,
    ) {}
}
