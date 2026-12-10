<?php

declare(strict_types=1);

namespace App\Sharing\Commands\HoldGatewayRun;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\LocksShareInstallation;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Exceptions\GatewayRunStale;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\Attributes\Load;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Many;
use App\Support\Resolver\Attributes\Scoped;
use Illuminate\Support\Collection;

/**
 * Locks the installation and holds it for the run. A run that takes the gateways over just now counts every endpoint
 * another run opened as closed, since it never adopts a process it did not start, and releases every operation another
 * run claimed without an outcome, so it claims them again at once.
 */
final readonly class HoldGatewayRunHandler extends SharingCommandHandler
{
    use LocksShareInstallation;

    /**
     * @param  ShareGatewayConfigurationResolver<Collection<int, ShareGatewayConfiguration>>  $configurations
     * @param  ShareGatewayOperationResolver<Collection<int, ShareGatewayOperation>>  $operations
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Many, Lock, Load('runningEndpoints')]
        #[Scoped(ShareGatewayConfigurationResolver::HAVING_ENDPOINTS_RUNNING_OUTSIDE)]
        private ShareGatewayConfigurationResolver $configurations,

        #[Many, Lock]
        #[Scoped(ShareGatewayOperationResolver::UNFINISHED, ShareGatewayOperationResolver::CLAIMED_BY_OTHER_THAN)]
        private ShareGatewayOperationResolver $operations,

    ) {}

    /**
     * @throws GatewayRunStale when a newer run holds the gateways
     */
    public function handle(HoldGatewayRunCommand $command): void
    {
        $runId = $command->runId;

        $installation = $this->lockedInstallation();

        if (! $installation->pauseFor($runId)) {
            return;
        }

        foreach ($this->configurations->resolve() as $configuration) {
            $this->closeEndpointsOutside($configuration, $runId);
        }

        foreach ($this->operations->resolve() as $operation) {
            $operation->releaseLease();
        }
    }

    private function closeEndpointsOutside(ShareGatewayConfiguration $configuration, string $runId): void
    {
        foreach ($configuration->endpointsRunningOutside($runId) as $endpoint) {
            $endpoint->moveTo(GatewayEndpointStatus::Closed);
        }
    }
}
