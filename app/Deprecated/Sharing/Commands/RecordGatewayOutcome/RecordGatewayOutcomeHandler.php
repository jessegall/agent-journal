<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Commands\RecordGatewayOutcome;

use App\Deprecated\Actors\ActorReference;
use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Resolvers\Sharing\ShareGatewayOperationResolver;
use App\Deprecated\Sharing\Commands\Support\SharingCommandHandler;
use App\Deprecated\Sharing\Concerns\LocksShareInstallation;
use App\Deprecated\Sharing\Concerns\RefusesStaleGatewayRuns;
use App\Deprecated\Sharing\Enums\GatewayEndpointStatus;
use App\Deprecated\Sharing\Enums\GatewayOperationType;
use App\Deprecated\Sharing\Enums\GatewayOutcome;
use App\Deprecated\Sharing\Enums\ShareAuditType;
use App\Deprecated\Sharing\Enums\ShareStatus;
use App\Deprecated\Sharing\Exceptions\GatewayLeaseRefused;
use App\Deprecated\Sharing\Models\Share;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayEndpoint;
use App\Deprecated\Sharing\Models\ShareGatewayOperation;
use App\Deprecated\Sharing\Commands\RecordGatewayOutcome\RecordGatewayOutcomeCommand;

/**
 * Records a gateway outcome under the locks of the installation, configuration, endpoint, shares and operation, once
 * the run still holds them: an opened endpoint activates its waiting shares, a failed open fails them and a close ends
 * the endpoint. A replay writes nothing.
 *
 * @deprecated
 */
final readonly class RecordGatewayOutcomeHandler extends SharingCommandHandler
{
    use LocksShareInstallation;
    use RefusesStaleGatewayRuns;

    /**
     * @param  ShareGatewayOperationResolver<ShareGatewayOperation>  $operation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        private ShareGatewayOperationResolver $operation,

    ) {}

    public function handle(RecordGatewayOutcomeCommand $command): void
    {
        $this->assertCurrentGatewayRun($this->lockedInstallation(), $command->runId);

        $claimed = $this->operation->byId($command->operationId)->resolve();

        $configuration = $this->lockedConfigurationOf($claimed);
        $endpoint = $this->startedEndpoint($configuration, $command);
        $opens = $claimed->type === GatewayOperationType::Open;
        $shares = $this->shares($opens, $configuration);
        $operation = $configuration->getShareGatewayOperation($command->operationId);

        $this->applyOutcome($command, $operation, $endpoint, $configuration, $shares, $opens);
    }

    /**
     * The configuration the operation runs under, locked before its shares and the operation itself.
     */
    private function lockedConfigurationOf(ShareGatewayOperation $operation): ShareGatewayConfiguration
    {
        $configurationId = $operation->share_gateway_configuration_id;

        return ShareGatewayConfigurationResolver::one($configurationId)->locked()->resolve();
    }

    /**
     * The endpoint of the command's version that its run started.
     *
     * @throws GatewayLeaseRefused when the run started no such endpoint
     */
    private function startedEndpoint(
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

        if (! $configuration->hasLiveShares()) {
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

        return array_values($configuration->sharesAwaitingGateway->all());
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
        $operationId = $command->operationId;

        if (! $operation->isHeldBy($command->runId, $command->endpointVersion, $command->leaseToken)) {
            throw GatewayLeaseRefused::forOperation($operationId);
        }

        if ($operation->hasOutcome()) {
            return;
        }

        if (! $operation->leaseIsLive()) {
            throw GatewayLeaseRefused::forOperation($operationId);
        }

        $outcome = $command->outcome;

        $operation->finish($outcome);

        if (! $opens) {
            $endpoint->moveTo(GatewayEndpointStatus::Closed);

            return;
        }

        if ($outcome === GatewayOutcome::Succeeded) {
            $this->opened($endpoint, $configuration, $shares);

            return;
        }

        $this->failed($endpoint, $shares);
    }
}
