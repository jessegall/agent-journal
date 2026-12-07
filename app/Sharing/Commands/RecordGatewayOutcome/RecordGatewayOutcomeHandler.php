<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordGatewayOutcome;

use App\Actors\ActorReference;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Resolvers\Sharing\ShareResolver;
use App\Sharing\Commands\Support\SharingCommandHandler;
use App\Sharing\Concerns\RefusesStaleGatewayRuns;
use App\Sharing\Enums\GatewayEndpointStatus;
use App\Sharing\Enums\GatewayOperationType;
use App\Sharing\Enums\GatewayOutcome;
use App\Sharing\Enums\ShareAuditType;
use App\Sharing\Enums\ShareStatus;
use App\Sharing\Exceptions\GatewayLeaseRefused;
use App\Sharing\Models\Share;
use App\Sharing\Models\ShareGatewayConfiguration;
use App\Sharing\Models\ShareGatewayEndpoint;
use App\Sharing\Models\ShareGatewayOperation;
use App\Sharing\Models\ShareInstallation;
use App\Support\Resolver\Attributes\Lock;
use App\Support\Resolver\Attributes\Resolver;

/**
 * Records a gateway outcome under the locks of the installation, configuration, endpoint, shares and operation, once
 * the run still holds them: an opened endpoint activates its waiting shares, a failed open fails them and a close ends
 * the endpoint. A replay writes nothing.
 */
final readonly class RecordGatewayOutcomeHandler extends SharingCommandHandler
{
    use RefusesStaleGatewayRuns;

    /**
     * @param  ShareResolver<Share>  $lockedShareResolver
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ShareGatewayOperationResolver $operation,

        #[Resolver]
        private ShareResolver $shareResolver,

        #[Lock]
        private ShareResolver $lockedShareResolver,

        #[Resolver]
        private ShareGatewayConfigurationResolver $configuration,

    ) {}

    public function handle(RecordGatewayOutcomeCommand $command): void
    {
        $this->assertCurrentGatewayRun(ShareInstallation::create(), $command->runId);
        $claimed = $this->operation->one($command->operationId)->resolve();
        $configuration = $this->configuration->ofId($claimed->share_gateway_configuration_id)->locked()->one()->resolve();

        $endpoint = self::startedEndpoint($configuration, $command);

        $opens = $claimed->type === GatewayOperationType::Open;
        $shares = $this->shares($opens, $configuration);
        $operation = $this->operation->ofId($command->operationId)->locked()->one()->resolve();

        $this->applyOutcome($command, $operation, $endpoint, $configuration, $shares, $opens);
    }

    /**
     * The endpoint of the command's version that its run started.
     *
     * @throws GatewayLeaseRefused when the run started no such endpoint
     */
    private static function startedEndpoint(
        ShareGatewayConfiguration $configuration,
        RecordGatewayOutcomeCommand $command,
    ): ShareGatewayEndpoint {
        $version = $command->endpointVersion;

        return $configuration->endpointOf($version, $command->runId)->firstOr(
            static fn () => throw GatewayLeaseRefused::forEndpoint($configuration->id, $version),
        );
    }

    /**
     * @param  list<Share>  $shares
     */
    private function opened(
        ShareGatewayEndpoint $endpoint,
        ShareGatewayConfiguration $configuration,
        array $shares,
    ): void {
        $endpoint->moveTo(GatewayEndpointStatus::Open);

        foreach ($shares as $share) {
            $share->activate();
            $share->createShareAudit(ShareAuditType::Activated, ActorReference::system(), null);
        }

        if (! $this->shareResolver->hasAnyLiveOn($configuration->id)->resolve()) {
            ShareGatewayOperation::create($configuration, GatewayOperationType::Close);
        }
    }

    /**
     * Fails the pending shares once; a share that failed before keeps its one audit.
     *
     * @param  list<Share>  $shares
     */
    private function failed(ShareGatewayEndpoint $endpoint, array $shares): void
    {
        $endpoint->moveTo(GatewayEndpointStatus::Closed);

        foreach ($shares as $share) {
            if ($share->status !== ShareStatus::Pending) {
                continue;
            }

            $share->failActivation();

            $share->createShareAudit(ShareAuditType::ActivationFailed, ActorReference::system(), 'gateway_open_failed');
        }
    }

    /**
     * @return list<Share>
     */
    private function shares(bool $opens, ShareGatewayConfiguration $configuration): array
    {
        if (! $opens) {
            return [];
        }

        return $this->lockedShareResolver->awaitingGatewayServedBy($configuration->id)->resolve();
    }

    /** @param list<Share> $shares */
    private function applyOutcome(
        RecordGatewayOutcomeCommand $command,
        ShareGatewayOperation $operation,
        ShareGatewayEndpoint $endpoint,
        ShareGatewayConfiguration $configuration,
        array $shares,
        bool $opens,
    ): void {
        if (! $operation->isHeldBy($command->runId, $command->endpointVersion, $command->leaseToken)) {
            throw GatewayLeaseRefused::forOperation($command->operationId);
        }

        if ($operation->hasOutcome()) {
            return;
        }

        if (! $operation->leaseIsLive()) {
            throw GatewayLeaseRefused::forOperation($command->operationId);
        }

        $operation->finish($command->outcome);

        if (! $opens) {
            $endpoint->moveTo(GatewayEndpointStatus::Closed);

            return;
        }

        if ($command->outcome === GatewayOutcome::Succeeded) {
            $this->opened($endpoint, $configuration, $shares);

            return;
        }

        $this->failed($endpoint, $shares);
    }
}
