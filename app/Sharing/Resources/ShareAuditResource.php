<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Sharing\Enums\ShareAuditType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share audit as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShareAuditResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string|null $shareId,
        public readonly ShareAuditType $type,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string|null $reasonCode,
        public readonly CarbonImmutable $createdAt,
    ) {}
}
