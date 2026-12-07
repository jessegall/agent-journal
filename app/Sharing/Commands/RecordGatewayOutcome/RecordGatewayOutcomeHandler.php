<?php

declare(strict_types=1);

namespace App\Sharing\Commands\RecordGatewayOutcome;

use App\Sharing\Concerns\LocksShareInstallation;
use App\Actors\ActorReference;
use App\Bus\Attributes\RunContext;
use App\Bus\Enums\CommandEntry;
use App\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Resolvers\Sharing\ShareGatewayOperationResolver;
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
use App\Support\Resolver\Attributes\Bind;

/**
 * Records a gateway outcome under the locks of the installation, configuration, endpoint, shares and operation, once
 * the run still holds them: an opened endpoint activates its waiting shares, a failed open fails them and a close ends
 * the endpoint. A replay writes nothing.
 */
#[RunContext(CommandEntry::ShareGateway, 'sharing supervisor')]
final readonly class RecordGatewayOutcomeHandler extends SharingCommandHandler
{
    use LocksShareInstallation;

    use RefusesStaleGatewayRuns;

    /**
     * @param  ShareGatewayOperationResolver<ShareGatewayOperation>  $operation
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind]
        private ShareGatewayOperationResolver $operation,

    ) {}

    public function handle(RecordGatewayOutcomeCommand $command): void
    {
        $this->assertCurrentGatewayRun($this->lockedInstallation(), $command->runId);

        $claimed = $this->operation->resolve();

        $configuration = self::lockedConfigurationOf($claimed);
        $endpoint = self::startedEndpoint($configuration, $command);
        $opens = $claimed->type === GatewayOperationType::Open;
        $shares = self::shares($opens, $configuration);
        $operation = $configuration->getShareGatewayOperation($command->operationId);

        $this->applyOutcome($command, $operation, $endpoint, $configuration, $shares, $opens);
    }

    /**
     * The configuration the operation runs under, locked before its shares and the operation itself.
     */
    private static function lockedConfigurationOf(ShareGatewayOperation $operation): ShareGatewayConfiguration
    {
        $configurationId = $operation->share_gateway_configuration_id;

        return ShareGatewayConfigurationResolver::one($configurationId)->locked()->resolve();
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
    private static function opened(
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
    private static function shares(bool $opens, ShareGatewayConfiguration $configuration): array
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
            self::opened($endpoint, $configuration, $shares);

            return;
        }

        $this->failed($endpoint, $shares);
    }
}
