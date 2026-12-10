<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Models\Share;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share audit as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShareAuditResource extends Resource
{
    /**
     * @param  RelatedResource<ShareResource>  $share
     */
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
        #[RelatedResourceOf(Share::class)]
        public readonly RelatedResource $share = new RelatedResource(),
    ) {}
}
