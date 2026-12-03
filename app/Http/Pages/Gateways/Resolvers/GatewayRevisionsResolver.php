<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways\Resolvers;

use App\Http\Pages\Resolver;
use App\Sharing\Data\GatewayRevisionData;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\ShareGatewayRegistry;

/**
 * Every share gateway revision with its readiness, endpoint and the shares disabling it would revoke.
 *
 * @extends Resolver<list<GatewayRevisionData>>
 */
final class GatewayRevisionsResolver extends Resolver
{
    public function __construct(private readonly ShareGatewayRegistry $gateways) {}

    /**
     * @return list<GatewayRevisionData>
     */
    public function resolve(): array
    {
        return array_map(
            fn (ShareGatewayConfiguration $configuration) => GatewayRevisionData::fromConfiguration(
                $configuration,
                $this->gateways,
            ),
            ShareGatewayConfiguration::findAllRevisions(),
        );
    }
}
