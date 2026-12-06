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
use App\Sharing\Support\GatewayRunHolder;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Resolver;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

/**
 * Claims a gateway operation for the run, which takes the installation over from older runs. An open reuses the run's
 * running endpoint or starts the next version; a close moves the endpoint to closing, or is done at once with none
 * running.
 */
final readonly class ClaimGatewayOperationHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayEndpointResolver<ShareGatewayEndpoint>  $endpoint
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareGatewayOperationResolver $operation,

        #[Locked]
        private ShareGatewayEndpointResolver $endpoint,

        #[Resolver]
        private ShareGatewayConfigurationResolver $configuration,

        // ----------[ Dependencies ]----------

        private GatewayRunHolder $runs,

    ) {}

    /**
     * @return Option<ClaimedGatewayOperation>
     */
    public function handle(ClaimGatewayOperationCommand $command): Option
    {
        $this->runs->hold($command->runId);
        $found = $this->operationIdOf($command);

        if ($found->isEmpty()) {
            return None::create();
        }

        return $this->claimById($found->get(), $command->runId);
    }

    /**
     * The operation the command names, or else the next one any run may claim.
     *
     * @return Option<string>
     */
    private function operationIdOf(ClaimGatewayOperationCommand $command): Option
    {
        if ($command->operationId !== null) {
            return new Some($command->operationId);
        }

        return $this->operation->nextClaimable()->resolve();
    }

    /**
     * Claims the operation with its configuration locked first, then the operation.
     *
     * @return Option<ClaimedGatewayOperation>
     */
    private function claimById(string $operationId, string $runId): Option
    {
        $configurationId = $this->operation->one($operationId)->resolve()->share_gateway_configuration_id;
        $configuration = $this->configuration->ofId($configurationId)->locked()->one()->resolve();
        $running = $this->endpoint->runningFor($configuration, $runId)->optional()->resolve();
        $operation = $this->operation->ofId($operationId)->locked()->one()->resolve();

        return $this->claim($operation, $running, $configuration, $runId);
    }

    /**
     * @param  Option<ShareGatewayEndpoint>  $running
     * @return Option<ClaimedGatewayOperation>
     */
    private function claim(
        ShareGatewayOperation $operation,
        Option $running,
        ShareGatewayConfiguration $configuration,
        string $runId,
    ): Option {
        if (! $operation->isClaimable()) {
            return None::create();
        }

        if ($operation->type === GatewayOperationType::Close && $running->isEmpty()) {
            $operation->finish(GatewayOutcome::Succeeded);

            return None::create();
        }

        $endpoint = $running->getOrCall(
            fn () => $this->newEndpointOf($configuration, $runId),
        );

        if ($operation->type === GatewayOperationType::Close) {
            $endpoint->moveTo(GatewayEndpointStatus::Closing);
        }

        $claim = $operation->claimFor($runId, $endpoint, $configuration->to_configuration);

        return Some::create(new ClaimedGatewayOperation($operation->type, $claim));
    }

    /**
     * A new endpoint version of the configuration for the run, after every version it had.
     */
    private function newEndpointOf(ShareGatewayConfiguration $configuration, string $runId): ShareGatewayEndpoint
    {
        $version = $this->endpoint->nextVersionFor($configuration)->resolve();

        return ShareGatewayEndpoint::create($configuration, $version, $runId);
    }
}
