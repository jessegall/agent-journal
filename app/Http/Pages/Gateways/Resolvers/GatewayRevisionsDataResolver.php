<?php

declare(strict_types=1);

namespace App\Http\Pages\Gateways\Resolvers;

use App\Http\Pages\PageDataResolver;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Sharing\Data\GatewayRevisionData;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Support\ShareGatewayRegistry;
use Illuminate\Container\Attributes\Scoped;

/**
 * Every share gateway revision with its readiness, endpoint and the shares disabling it would revoke.
 *
 * @extends PageDataResolver<list<GatewayRevisionData>>
 */
#[Scoped]
final class GatewayRevisionsDataResolver extends PageDataResolver
{
    public function __construct(private readonly ShareGatewayRegistry $gateways) {}

    /**
     * @return list<GatewayRevisionData>
     */
    protected function resolveValue(): array
    {
        return array_map(
            fn (ShareGatewayConfiguration $configuration) => GatewayRevisionData::fromConfiguration(
                $configuration,
                $this->gateways,
            ),
            ShareGatewayConfigurationResolver::allRevisions()->resolve(),
        );
    }
}
