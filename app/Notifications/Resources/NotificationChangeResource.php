<?php

declare(strict_types=1);

namespace App\Notifications\Resources;

use App\Notifications\Enums\NotificationMutationType;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A notification change as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class NotificationChangeResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly int $version,
        public readonly NotificationMutationType $mutationType,
        public readonly int $sequence,
        public readonly CarbonImmutable|null $createdAt = null,
    ) {}
}
