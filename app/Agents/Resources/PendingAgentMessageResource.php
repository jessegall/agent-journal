<?php

declare(strict_types=1);

namespace App\Agents\Resources;

use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A pending agent message as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class PendingAgentMessageResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $actorType,
        #[Ulid]
        public readonly string $actorId,
        public readonly string $originType,
        #[Ulid]
        public readonly string $originId,
        public readonly bool $requestsAttention,
        public readonly CarbonImmutable|null $createdAt,
        public readonly CarbonImmutable|null $updatedAt,
    ) {}
}
