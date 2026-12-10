<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Resources;

use App\Deprecated\Models\Support\Attributes\RelatedResourceOf;
use App\Deprecated\Models\Support\RelatedResource;
use App\Deprecated\Records\Concerns\IncludesRecordMetadata;
use App\Deprecated\Records\RecordMetadata;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\GatewayOutcome;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayEndpoint;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A share gateway operation as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShareGatewayOperationResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<ShareGatewayConfigurationResource>  $shareGatewayConfiguration
     * @param  RelatedResource<ShareGatewayEndpointResource>  $shareGatewayEndpoint
     */
    public function __construct(
        #[Ulid]
        public readonly string $shareGatewayConfigurationId,
        public readonly int $configurationVersion,
        #[Ulid]
        public readonly string|null $shareGatewayEndpointId,
        public readonly int|null $endpointVersion,
        public readonly GatewayOperationType $type,
        public readonly CarbonImmutable|null $leaseEndsAt,
        public readonly GatewayOutcome|null $outcomeCode,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(ShareGatewayConfiguration::class)]
        public readonly RelatedResource $shareGatewayConfiguration = new RelatedResource(),
        #[RelatedResourceOf(ShareGatewayEndpoint::class)]
        public readonly RelatedResource $shareGatewayEndpoint = new RelatedResource(),
    ) {}
}
