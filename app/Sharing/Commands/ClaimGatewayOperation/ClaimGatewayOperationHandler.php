<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ClaimGatewayOperation;

use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareGatewayEndpointResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Support\ClaimedGatewayOperation;
use App\Sharing\Support\GatewayRuns;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\Option;

/**
 * Claims a gateway operation for the run, which takes the installation over from older runs. An open reuses the run's
 * running endpoint or starts the next version; a close moves the endpoint to closing, or is done at once with none
 * running.
 */
final readonly class ClaimGatewayOperationHandler extends SharingCommandHandler
{
    public function __construct(
        private GatewayRuns $runs,
        #[Resolver]
        private ShareGatewayOperationResolver $shareGatewayOperationResolver,
        #[Resolver(lock: true)]
        private ShareGatewayEndpointResolver $shareGatewayEndpointResolver,
        #[Resolver]
        private ShareGatewayConfigurationResolver $shareGatewayConfigurationResolver,
    ) {}

    public function handle(ClaimGatewayOperationCommand $command): ClaimedGatewayOperation|null
    {
        $this->runs->hold($command->runId);

        $found = Option::fromValue($command->operationId);

        if ($found->isEmpty()) {
            $found = $this->shareGatewayOperationResolver->nextClaimable()->resolve();
        }

        if ($found->isEmpty()) {
            return null;
        }

        $operationId = $found->get();

        $configuration = $this->shareGatewayConfigurationResolver->ofId($this->shareGatewayOperationResolver->of($operationId)->one()->resolve()->share_gateway_configuration_id)->locked()->one()->resolve();

        $running = $this->shareGatewayEndpointResolver->runningOf($configuration, $command->runId)->optional()->resolve();
        $operation = $this->shareGatewayOperationResolver->ofId($operationId)->locked()->one()->resolve();

        return $this->claim($operation, $running, $configuration, $command->runId);
    }

    /** @param Option<ShareGatewayEndpoint> $running */
    private function claim(
        ShareGatewayOperation $operation,
        Option $running,
        ShareGatewayConfiguration $configuration,
        string $runId,
    ): ClaimedGatewayOperation|null {
        if (! $operation->isClaimable()) {
            return null;
        }

        if ($operation->type === GatewayOperationType::Close && $running->isEmpty()) {
            $operation->finish(GatewayOutcome::Succeeded);

            return null;
        }

        $endpoint = $running->getOrCall(
            fn () => $this->newEndpointOf($configuration, $runId),
        );

        if ($operation->type === GatewayOperationType::Close) {
            $endpoint->moveTo(GatewayEndpointStatus::Closing);
        }

        $claim = $operation->claimFor($runId, $endpoint, $configuration->to_configuration);

        return new ClaimedGatewayOperation(
            $operation->type,
            $claim,
        );
    }

    /**
     * A new endpoint version of the configuration for the run, after every version it had.
     */
    private function newEndpointOf(ShareGatewayConfiguration $configuration, string $runId): ShareGatewayEndpoint
    {
        $version = $this->shareGatewayEndpointResolver->nextVersionOf($configuration)->resolve();

        return ShareGatewayEndpoint::create($configuration, $version, $runId);
    }
}
