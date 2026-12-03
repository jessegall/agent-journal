<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SkillResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $numberGroupId,
        public readonly int $number,
        public readonly string $key,
        public readonly string $ownerType,
        #[Ulid]
        public readonly string $ownerId,
        public readonly string|null $environment,
        public readonly CarbonImmutable|null $retiredAt,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
