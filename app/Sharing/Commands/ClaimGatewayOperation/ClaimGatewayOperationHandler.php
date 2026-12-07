<?php

declare(strict_types=1);

namespace App\Sharing\Commands\ClaimGatewayOperation;

use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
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
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Optional;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Scopes\PredicateScope;
use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

// ----------[ Scopes ]----------

#[Scoped(ShareGatewayOperation::class, new PredicateScope('nextClaimable'))]

// ----------[ Attributes ]----------

#[RunContext(CommandEntry::ShareGateway, 'sharing supervisor')]

/**
 * Claims a gateway operation for the run, which takes the installation over from older runs. An open reuses the run's
 * running endpoint or starts the next version; a close moves the endpoint to closing, or is done at once with none
 * running.
 */
final readonly class ClaimGatewayOperationHandler extends SharingCommandHandler
{
    /**
     * @param  ShareGatewayOperationResolver<Option<ShareGatewayOperation>>  $named
     * @param  ShareGatewayOperationResolver<Option<ShareGatewayOperation>>  $next
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Optional, Bind('namedOperationId'), Scoped]
        private ShareGatewayOperationResolver $named,

        #[Optional]
        private ShareGatewayOperationResolver $next,

        // ----------[ Dependencies ]----------

        private GatewayRunHolder $runs,

    ) {}

    /**
     * @return Option<ClaimedGatewayOperation>
     */
    public function handle(ClaimGatewayOperationCommand $command): Option
    {
        $runId = $command->runId;

        $this->runs->hold($runId);

        $found = $this->operationOf($command);

        if ($found->isEmpty()) {
            return None::create();
        }

        return $this->claimLocked($found->get(), $runId);
    }

    /**
     * Claims the operation with its configuration locked first, then the operation through it.
     *
     * @return Option<ClaimedGatewayOperation>
     */
    private function claimLocked(ShareGatewayOperation $found, string $runId): Option
    {
        $configurationId = $found->share_gateway_configuration_id;
        $configuration = ShareGatewayConfigurationResolver::one($configurationId)->locked()->resolve();
        $running = $configuration->runningEndpointOf($runId);
        $operation = $configuration->getShareGatewayOperation($found->id);

        return $this->claim($operation, $running, $configuration, $runId);
    }

    /**
     * The operation the command names, or else the next one any run may claim; read unlocked, so its configuration
     * is locked before it.
     *
     * @return Option<ShareGatewayOperation>
     */
    private function operationOf(ClaimGatewayOperationCommand $command): Option
    {
        if ($command->operationId !== null) {
            return $this->named->resolve();
        }

        return $this->next->resolve();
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

        $type = $operation->type;

        if ($this->hasNothingToClose($type, $running)) {
            $operation->finish(GatewayOutcome::Succeeded);

            return None::create();
        }

        $endpoint = $running->getOrCall(
            fn () => $this->newEndpointOf($configuration, $runId),
        );

        if ($type === GatewayOperationType::Close) {
            $endpoint->moveTo(GatewayEndpointStatus::Closing);
        }

        $claim = $operation->claimFor($runId, $endpoint, $configuration->to_configuration);

        return Some::create(new ClaimedGatewayOperation($type, $claim));
    }

    /**
     * A new endpoint version of the configuration for the run, after every version it had.
     */
    private function newEndpointOf(ShareGatewayConfiguration $configuration, string $runId): ShareGatewayEndpoint
    {
        $version = $configuration->next_endpoint_version;

        return $configuration->createShareGatewayEndpoint($version, $runId);
    }

    /** @param  \PhpOption\Option<*>  $running */
    private function hasNothingToClose(GatewayOperationType $type, Option $running): bool
    {
        return $type === GatewayOperationType::Close && $running->isEmpty();
    }
}
