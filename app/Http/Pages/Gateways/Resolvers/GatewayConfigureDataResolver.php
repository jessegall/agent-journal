<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Sharing\Data\GatewayConfigureSectionData;
use App\Sharing\Support\ShareGatewayRegistry;
use Illuminate\Container\Attributes\Scoped;

/**
 * What configuring a share gateway offers: the gateways there are.
 *
 * @extends PageDataResolver<GatewayConfigureSectionData>
 */
#[Scoped]
final class GatewayConfigureDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShareGatewayRegistry $gateways) {}

    protected function resolveValue(): GatewayConfigureSectionData
    {
        return GatewayConfigureSectionData::from(['gatewayKeys' => $this->gateways->keys()]);
    }
}
