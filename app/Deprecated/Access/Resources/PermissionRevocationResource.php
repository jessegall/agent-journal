<?php

declare(strict_types=1);

namespace App\Deprecated\Access\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A permission revocation as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class PermissionRevocationResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $permissionSource,
        public readonly string $revokedByType,
        #[Ulid]
        public readonly string $revokedById,
        public readonly CarbonImmutable $revokedAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
