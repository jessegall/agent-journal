<?php

declare(strict_types=1);

namespace App\Deprecated\Http\Pages\Gateways\Resolvers;

use App\Deprecated\Http\Pages\PageDataResolver;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Data\GatewayRevisionData;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Support\ShareGatewayRegistry;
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
