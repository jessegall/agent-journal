<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Sharing\Enums\GatewayEndpointStatus;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share gateway endpoint as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShareGatewayEndpointResource extends Resource
{
    /**
     * @param  RelatedResource<ShareGatewayConfigurationResource>  $shareGatewayConfiguration
     */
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
        #[RelatedResourceOf(ShareGatewayConfiguration::class)]
        public readonly RelatedResource $shareGatewayConfiguration = new RelatedResource(),
    ) {}
}
