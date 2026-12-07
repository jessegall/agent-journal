<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use App\Skills\Enums\GenerationStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill generation as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SkillGenerationResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly GenerationStatus $status,
        public readonly string|null $errorReason = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
