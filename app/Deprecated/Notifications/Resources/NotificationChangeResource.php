<?php

declare(strict_types=1);

namespace App\Deprecated\Notifications\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Notifications\Enums\NotificationMutationType;
use App\Deprecated\Notifications\Models\NotificationScope;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notification change as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class NotificationChangeResource extends Resource
{
    /**
     * @param  RelatedResource<NotificationScopeResource>  $scope
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $version,
        public readonly NotificationMutationType $mutationType,
        public readonly int $sequence,
        public readonly CarbonImmutable|null $createdAt = null,
        #[RelatedResourceOf(NotificationScope::class)]
        public readonly RelatedResource $scope = new RelatedResource(),
    ) {}
}
