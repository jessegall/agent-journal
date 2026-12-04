<?php

declare(strict_types=1);

namespace Domain\Chat\Resources;

use Carbon\CarbonImmutable;
use Domain\Chat\Enums\ActivityMarkKind;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A chat's activity mark as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ActivityMarkResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly ActivityMarkKind|null $kind,
        public readonly string|null $subject,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
