<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways\Resolvers;

use App\Http\Pages\Resolver;
use App\Sharing\Data\GatewayConfigureSectionData;
use App\Sharing\Support\ShareGatewayRegistry;

/**
 * What configuring a share gateway offers: the gateways there are.
 *
 * @extends Resolver<GatewayConfigureSectionData>
 */
final class GatewayConfigureResolver extends Resolver
{
    public function __construct(private readonly ShareGatewayRegistry $gateways) {}

    public function resolve(): GatewayConfigureSectionData
    {
        return GatewayConfigureSectionData::from(['gatewayKeys' => $this->gateways->keys()]);
    }
}
