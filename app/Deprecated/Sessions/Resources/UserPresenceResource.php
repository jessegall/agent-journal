<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An user presence as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class UserPresenceResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly CarbonImmutable $lastHeartbeatAt,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
