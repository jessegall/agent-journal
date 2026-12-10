<?php

declare(strict_types=1);

namespace App\Resolvers\Sharing;

use App\Resolvers\Dtos\Support\SupervisorRunSelection;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Support\Resolver\AbstractResolver;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\ResolverContext;
use App\Support\Resolver\ResolverFactory;
use Illuminate\Support\Collection;

/**
 * The gateway configurations with endpoints the supervisor run opened, with their running endpoints.
 *
 * @extends AbstractResolver<Collection<int, ShareGatewayConfiguration>>
 *
 * @deprecated
 */
final class RunGatewayConfigurationResolver extends AbstractResolver
{
    /**
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $configurations
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Load('runningEndpoints')]
        private readonly ShareGatewayConfigurationResolver $configurations,

        // ----------[ Dependencies ]----------

        private readonly SupervisorRunSelection $page,

    ) {}

    /**
     * The resolver of the configurations the run has endpoints open on.
     */
    public static function ofRun(string $runId): self
    {
        $selection = new SupervisorRunSelection($runId);
        $context = ResolverContext::of(['page' => $selection]);

        return ResolverFactory::build(self::class, $context, ['page' => $selection]);
    }

    /**
     * @return Collection<int, ShareGatewayConfiguration>
     */
    protected function resolveValue(): Collection
    {
        return $this->configurations->havingOpenEndpointsOf($this->page->runId)->resolve();
    }
}
