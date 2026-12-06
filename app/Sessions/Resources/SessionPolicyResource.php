<?php

declare(strict_types=1);

namespace App\Sessions\Resources;

use App\Profiles\ProfileKey;
use Carbon\CarbonImmutable;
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
        public readonly ProfileKey|null $profileKey,
        public readonly int|null $profileRevision,
        public readonly string|null $scratchIdentity,
        public readonly int $workspaceGeneration,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
