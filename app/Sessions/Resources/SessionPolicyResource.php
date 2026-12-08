<?php

declare(strict_types=1);

namespace App\Sessions\Resources;

use App\Sessions\Support\StartProfileKey;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\MapInputName;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A session policy as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class SessionPolicyResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly StartProfileKey|null $profileKey,
        #[MapInputName('profile_revision')]
        public readonly int|null $startRevision,
        public readonly string|null $scratchIdentity,
        public readonly int $workspaceGeneration,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
