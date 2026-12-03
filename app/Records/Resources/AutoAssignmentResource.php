<?php

declare(strict_types=1);

namespace App\Records\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An auto assignment as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class AutoAssignmentResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $assignableType,
        #[MapInputName('enabled')]
        public readonly bool $isEnabled,
        public readonly int $size,
        public readonly int $configurationRevision,
        public readonly CarbonImmutable|null $lastServedAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
