<?php

declare(strict_types=1);

namespace App\Sharing\Resolvers;

use App\Models\Sharing\ShareGatewayConfiguration;
use App\Resolvers\Resolver;
use App\Sharing\Data\GatewayRevisionData;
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
