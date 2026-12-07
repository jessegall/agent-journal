<?php

declare(strict_types=1);

namespace App\Sharing\Resources;

use App\Sharing\Enums\GatewayEndpointStatus;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share gateway endpoint as it is sent out: the one value the model gives through asResource().
 */
#[TypeScript]
final class ShareGatewayEndpointResource extends Resource
{
    public function __construct(
        #[Ulid]
        public readonly string $id,
        #[Ulid]
        public readonly string $shareGatewayConfigurationId,
        public readonly int $endpointVersion,
        public readonly string $publicOrigin,
        public readonly GatewayEndpointStatus $status,
        public readonly CarbonImmutable|null $lastHealthAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
    ) {}
}
