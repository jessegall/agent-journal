<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Resources;

use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;
use App\Deprecated\Sharing\Resources\ShareGatewayEndpointResource;
use App\Deprecated\Sharing\Resources\ShareResource;
use App\Deprecated\Sharing\Resources\ShareGatewayOperationResource;
use App\Deprecated\Sharing\Resources\SharePreviewResource;

/**
 * A share gateway configuration as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class ShareGatewayConfigurationResource extends Resource
{
    /**
     * @param  Collection<int, ShareGatewayEndpointResource>  $endpoints
     * @param  Collection<int, ShareResource>  $liveShares
     * @param  Collection<int, ShareResource>  $openShares
     * @param  Collection<int, ShareGatewayEndpointResource>  $runningEndpoints
     * @param  Collection<int, ShareGatewayOperationResource>  $shareGatewayOperations
     * @param  Collection<int, SharePreviewResource>  $sharePreviews
     * @param  Collection<int, ShareResource>  $shares
     * @param  Collection<int, ShareResource>  $sharesAwaitingGateway
     * @param  Collection<int, ShareGatewayOperationResource>  $unfinishedOpens
     */
    public function __construct(
        #[Ulid]
        public readonly string $id,
        public readonly string $gatewayKey,
        public readonly int $configurationVersion,
        public readonly bool $isDefault,
        public readonly CarbonImmutable|null $disabledAt = null,
        public readonly CarbonImmutable|null $createdAt = null,
        public readonly CarbonImmutable|null $updatedAt = null,
        #[DataCollectionOf(ShareGatewayEndpointResource::class)]
        public readonly Collection $endpoints = new Collection(),
        #[DataCollectionOf(ShareResource::class)]
        public readonly Collection $liveShares = new Collection(),
        #[DataCollectionOf(ShareResource::class)]
        public readonly Collection $openShares = new Collection(),
        #[DataCollectionOf(ShareGatewayEndpointResource::class)]
        public readonly Collection $runningEndpoints = new Collection(),
        #[DataCollectionOf(ShareGatewayOperationResource::class)]
        public readonly Collection $shareGatewayOperations = new Collection(),
        #[DataCollectionOf(SharePreviewResource::class)]
        public readonly Collection $sharePreviews = new Collection(),
        #[DataCollectionOf(ShareResource::class)]
        public readonly Collection $shares = new Collection(),
        #[DataCollectionOf(ShareResource::class)]
        public readonly Collection $sharesAwaitingGateway = new Collection(),
        #[DataCollectionOf(ShareGatewayOperationResource::class)]
        public readonly Collection $unfinishedOpens = new Collection(),
    ) {}
}
