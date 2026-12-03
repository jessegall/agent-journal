<?php

declare(strict_types=1);

namespace Domain\Plans\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A phase check as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class PhaseCheckResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $phaseId,
        public readonly string $operation,
        public readonly string $outcome,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly CarbonImmutable $recordedAt,
    ) {}
}
