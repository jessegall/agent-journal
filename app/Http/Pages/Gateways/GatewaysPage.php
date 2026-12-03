<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways;

use App\Http\Pages\Attributes\Resolver;
use App\Sharing\Data\GatewayConfigurePartData;
use App\Sharing\Data\GatewayRevisionData;
use App\Http\Pages\Gateways\Resolvers\GatewayConfigureResolver;
use App\Http\Pages\Gateways\Resolvers\GatewayRevisionsResolver;
use App\Http\Pages\Gateways\Resolvers\SharingRunningResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The owner's share gateways: whether sharing runs, every revision with its readiness, endpoint and the shares disabling
 * it would revoke, and what configuring a gateway offers.
 */
#[TypeScript]
final class GatewaysPage extends Data
{
    /**
     * @param  list<GatewayRevisionData>  $revisions
     */
    public function __construct(
        #[Resolver(SharingRunningResolver::class)]
        public readonly bool $isSharingRunning,
        #[DataCollectionOf(GatewayRevisionData::class), Resolver(GatewayRevisionsResolver::class)]
        public readonly array $revisions,
        #[Resolver(GatewayConfigureResolver::class)]
        public readonly GatewayConfigurePartData $configure,
    ) {}
    public function title(): string
    {
        return 'Share gateways';
    }
}
