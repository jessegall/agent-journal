<?php

declare(strict_types=1);

namespace App\Skills\Resources;

use App\Skills\Enums\ReadEvidence;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A skill read entry as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SkillReadEntryResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $agentId,
        public readonly string $skillKey,
        public readonly ReadEvidence $evidence,
        public readonly CarbonImmutable $readAt,
    ) {}
}
