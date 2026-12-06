<?php

declare(strict_types=1);

namespace App\Sharing\Support;

use App\Resolvers\Sharing\ShareGatewayEndpointResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Exceptions\GatewayRunStale;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\Attributes\Locked;

/**
 * The supervisor run that holds the installation's gateways: a run newer than the holder takes them over, after which
 * every endpoint an older run opened counts as stopped and its unfinished claims are released, since a new run never
 * adopts a process it did not start.
 */
final readonly class GatewayRunHolder
{
    /**
     * @param  ShareGatewayEndpointResolver<ShareGatewayEndpoint>  $endpoint
     * @param  ShareGatewayOperationResolver<ShareGatewayOperation>  $operation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Locked]
        private ShareGatewayEndpointResolver $endpoint,

        #[Locked]
        private ShareGatewayOperationResolver $operation,

    ) {}

    /**
     * Locks the installation and holds it for the run.
     *
     * @throws GatewayRunStale when a newer run holds the gateways
     */
    public function hold(string $runId): void
    {
        $installation = ShareInstallation::create();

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
        foreach (array_values($this->endpoint->runningForOtherRuns($runId)->many()->resolve()->all()) as $endpoint) {
            $endpoint->moveTo(GatewayEndpointStatus::Closed);
        }
    }

    /**
     * Releases every operation another run holds without an outcome, so the run that took the gateways over claims it
     * again at once.
     */
    private function releaseAllButRun(string $runId): void
    {
        foreach ($this->operation->unfinishedClaimedByOtherThan($runId)->many()->resolve() as $operation) {
            $operation->releaseLease();
        }
    }
}
