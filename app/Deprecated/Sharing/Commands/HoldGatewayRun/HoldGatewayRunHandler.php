<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\HoldGatewayRun;

use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Concerns\LocksShareInstallation;
use App\Deprecated\Sharing\Enums\GatewayEndpointStatus;
use App\Deprecated\Sharing\Exceptions\GatewayRunStale;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Support\Resolver\Attributes\Load;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use App\Deprecated\Support\Resolver\Attributes\Many;
use Illuminate\Support\Collection;
use App\Deprecated\Sharing\Commands\HoldGatewayRun\HoldGatewayRunCommand;

/**
 * Locks the installation and holds it for the run. A run that takes the gateways over just now counts every endpoint
 * another run opened as closed, since it never adopts a process it did not start, and releases every operation another
 * run claimed without an outcome, so it claims them again at once.
 *
 * @deprecated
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
        private ShareGatewayConfigurationResolver $configurations,

        #[Many, Lock]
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

        foreach ($this->configurations->havingEndpointsRunningOutside($command->runId)->resolve() as $configuration) {
            $this->closeEndpointsOutside($configuration, $runId);
        }

        foreach ($this->operations->unfinished()->claimedByOtherThan($command->runId)->resolve() as $operation) {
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
