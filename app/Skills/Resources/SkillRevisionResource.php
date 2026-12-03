<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill revision as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SkillRevisionResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $skillId,
        public readonly int $revision,
        public readonly string $name,
        public readonly string $description,
        public readonly int $conditionVersion,
        public readonly string $authorType,
        #[Ulid]
        public readonly string $authorId,
        public readonly string|null $sourceKey,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
