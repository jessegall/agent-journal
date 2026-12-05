<?php

declare(strict_types=1);

namespace App\Shell\Resources;

use App\Shell\Enums\EvidenceSource;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An evidence read as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class EvidenceReadResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        #[Ulid]
        public readonly string $processRunId,
        #[Ulid]
        public readonly string $segmentRunId,
        public readonly EvidenceSource $source,
        public readonly int $firstByte,
        public readonly int $endByte,
        public readonly CarbonImmutable $readAt,
    ) {}
}
