<?php

declare(strict_types=1);

namespace Domain\Problems\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A problem ignore as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ProblemIgnoreResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $problemId,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $fingerprint,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
