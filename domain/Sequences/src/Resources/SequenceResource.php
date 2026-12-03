<?php

declare(strict_types=1);

namespace Domain\Sequences\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A sequence as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SequenceResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $projectId,
        public readonly string $name,
        public readonly string $summary,
        public readonly int $version,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
