<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An evidence permit as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class EvidencePermitResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $workingFolder,
        public readonly string $sourceLine,
        public readonly string $runnerType,
        #[Ulid]
        public readonly string $runnerId,
        public readonly int $byteCap,
        public readonly int $secondsCap,
        public readonly CarbonImmutable $expiresAt,
        public readonly CarbonImmutable|null $consumedAt,
        #[Ulid]
        public readonly string|null $processRunId,
        #[Ulid]
        public readonly string|null $shellRequestId,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
