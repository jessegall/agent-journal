<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Sharing\Dtos\Support\SupervisorRunSelection;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The gateways with endpoints another run than this one opened, with their running endpoints, locked for a change.
 *
 * @extends AbstractResolver<Collection<int, ShareGatewayConfiguration>>
 */
final class StrayEndpointGatewayResolver extends AbstractResolver
{
    /**
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $configurations
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('runningEndpoints'), Scoped(ShareGatewayConfigurationResolver::WITH_ENDPOINTS_RUNNING_OUTSIDE)]
        private readonly ShareGatewayConfigurationResolver $configurations,

    ) {}

    /**
     * The resolver of the gateways whose endpoints other runs than this one opened.
     */
    public static function outside(string $runId): self
    {
        $selection = new SupervisorRunSelection($runId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context);
    }

    /**
     * @return Collection<int, ShareGatewayConfiguration>
     */
    protected function resolveValue(): Collection
    {
        return $this->configurations->resolve();
    }
}
