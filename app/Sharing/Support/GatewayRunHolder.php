<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Sharing\Concerns\LocksShareInstallation;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Exceptions\GatewayRunStale;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayOperation;
use App\Support\Resolver\Attributes\Lock;
use Illuminate\Support\Collection;

/**
 * The supervisor run that holds the installation's gateways: a run newer than the holder takes them over, after which
 * every endpoint an older run opened counts as stopped and its unfinished claims are released, since a new run never
 * adopts a process it did not start.
 */
final readonly class GatewayRunHolder
{
    use LocksShareInstallation;

    /**
     * @param  ShareGatewayOperationResolver<ShareGatewayOperation>  $operation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ShareGatewayOperationResolver $operation,

    ) {}

    /**
     * Locks the installation and holds it for the run.
     *
     * @throws GatewayRunStale when a newer run holds the gateways
     */
    public function hold(string $runId): void
    {
        $installation = $this->lockedInstallation();

        if (! $installation->pauseFor($runId)) {
            return;
        }

        $this->stopAllButRun($runId);
        $this->releaseAllButRun($runId);
    }

    /**
     * Counts every endpoint another run opened as stopped: a new run never adopts a process it did not start.
     */
    private function stopAllButRun(string $runId): void
    {
        $outside = ShareGatewayConfigurationResolver::withEndpointsRunningOutside($runId)->locked();

        /**
         * @var Collection<int, ShareGatewayConfiguration> $configurations
         */
        $configurations = $outside->many()->resolve();

        foreach ($configurations as $configuration) {
            foreach ($configuration->endpointsRunningOutside($runId) as $endpoint) {
                $endpoint->moveTo(GatewayEndpointStatus::Closed);
            }
        }
    }

    /**
     * Releases every operation another run holds without an outcome, so the run that took the gateways over claims it
     * again at once.
     */
    private function releaseAllButRun(string $runId): void
    {
        $claimed = $this->operation->unfinishedClaimedByOtherThan($runId)->locked();

        /**
         * @var Collection<int, ShareGatewayOperation> $operations
         */
        $operations = $claimed->many()->resolve();

        foreach ($operations as $operation) {
            $operation->releaseLease();
        }
    }
}
